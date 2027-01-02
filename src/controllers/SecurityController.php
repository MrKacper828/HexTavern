<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\GuestSessionRepository;
use App\Repository\PasswordResetTokenRepository;
use App\Repository\PendingRegistrationRepository;
use App\Repository\UserRepository;
use App\Service\LoginRateLimiter;
use App\Service\MailService;
use App\Service\VerificationCodeService;
use PDOException;

final class SecurityController extends AppController
{
    private const MAX_EMAIL_LENGTH = 255;
    private const MIN_PASSWORD_LENGTH = 8;
    private const MAX_PASSWORD_LENGTH = 128;
    private const REMEMBER_ME_LIFETIME = 604800;

    private LoginRateLimiter $loginRateLimiter;
    private PendingRegistrationRepository $pendingRegistrationRepository;
    private PasswordResetTokenRepository $passwordResetTokenRepository;
    private VerificationCodeService $verificationCodeService;
    private MailService $mailService;

    public function __construct(
        ?UserRepository $userRepository = null,
        ?LoginRateLimiter $loginRateLimiter = null,
        ?PendingRegistrationRepository $pendingRegistrationRepository = null,
        ?PasswordResetTokenRepository $passwordResetTokenRepository = null,
        ?VerificationCodeService $verificationCodeService = null,
        ?MailService $mailService = null,
        ?GuestSessionRepository $guestSessionRepository = null,
    ) {
        parent::__construct(null, $userRepository ?? new UserRepository(), null, $guestSessionRepository);
        $this->loginRateLimiter = $loginRateLimiter ?? new LoginRateLimiter();
        $this->pendingRegistrationRepository = $pendingRegistrationRepository ?? new PendingRegistrationRepository();
        $this->passwordResetTokenRepository = $passwordResetTokenRepository ?? new PasswordResetTokenRepository();
        $this->verificationCodeService = $verificationCodeService ?? new VerificationCodeService();
        $this->mailService = $mailService ?? new MailService();
    }

    public function login(): void
    {
        $this->redirectIfAuthenticated();

        $this->render('login', [
            'pageTitle' => $this->t('auth.login_page_title'),
            'flashMessage' => $this->pullFlash('auth_success'),
            'warningMessage' => $this->pullFlash('auth_warning'),
        ]);
    }

    public function loginPost(): void
    {
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $this->redirectIfAuthenticated();

        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $remember = (string) ($_POST['remember'] ?? '') !== '';
        $clientIp = $this->getClientIp();

        $retryAfter = $this->loginRateLimiter->retryAfterSeconds($clientIp, $email);
        if ($retryAfter > 0) {
            http_response_code(429);
            if (!headers_sent()) {
                header('Retry-After: ' . $retryAfter);
            }

            $waitMinutes = max(1, (int) ceil($retryAfter / 60));
            $this->render('login', [
                'pageTitle' => $this->t('auth.login_page_title'),
                'errors' => [
                    $this->tc('auth.rate_limit_exceeded', $waitMinutes),
                ],
                'old' => [
                    'email' => $email,
                    'remember' => $remember,
                ],
                'flashMessage' => null,
            ]);
            return;
        }

        $isInputWithinBounds = $email !== ''
            && mb_strlen($email) <= self::MAX_EMAIL_LENGTH
            && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            && $password !== ''
            && mb_strlen($password) <= self::MAX_PASSWORD_LENGTH;

        $user = $isInputWithinBounds
            ? $this->getUserRepository()->findByEmail($email)
            : null;

        if ($user === null || !password_verify($password, $user->passwordHash())) {
            $this->loginRateLimiter->recordFailure($clientIp, $email);

            $safeLogEmail = preg_replace('/[\r\n\t]+/', ' ', mb_substr($email, 0, self::MAX_EMAIL_LENGTH)) ?? '';
            error_log(sprintf(
                '[HexTavern][Auth] Failed login attempt for email="%s" from ip="%s"',
                $safeLogEmail !== '' ? $safeLogEmail : '(empty)',
                $clientIp,
            ));

            http_response_code(401);
            $this->render('login', [
                'pageTitle' => $this->t('auth.login_page_title'),
                'errors' => [$this->t('auth.invalid_credentials')],
                'old' => [
                    'email' => $email,
                    'remember' => $remember,
                ],
                'flashMessage' => null,
            ]);
            return;
        }

        if ($user->isBlocked()) {
            $safeLogEmail = preg_replace('/[\r\n\t]+/', ' ', mb_substr($email, 0, self::MAX_EMAIL_LENGTH)) ?? '';
            error_log(sprintf(
                '[HexTavern][Auth] Blocked user login attempt for email="%s" from ip="%s"',
                $safeLogEmail !== '' ? $safeLogEmail : '(empty)',
                $clientIp,
            ));

            http_response_code(403);
            $this->render('login', [
                'pageTitle' => $this->t('auth.login_page_title'),
                'errors' => [$this->t('errors.account_suspended')],
                'old' => [
                    'email' => $email,
                    'remember' => $remember,
                ],
                'flashMessage' => null,
            ]);
            return;
        }

        $this->loginRateLimiter->clear($clientIp, $email);

        $this->ensureSession();
        session_regenerate_id(true);
        if ($remember) {
            $this->applySessionCookieLifetime(self::REMEMBER_ME_LIFETIME);
        }

        $_SESSION['user'] = [
            'id' => $user->id(),
            'name' => $user->username(),
            'email' => $user->email(),
            'role' => $user->role(),
            'remember' => $remember,
            'logged_in_at' => time(),
        ];

        $this->redirect('/campaigns');
    }

    public function logoutPost(): void
    {
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        if ($this->getUserRole() === 'guest') {
            $tokenHash = $this->getGuestTokenHash();
            if ($tokenHash !== null) {
                $this->getGuestSessionRepository()->markLeftByTokenHash($tokenHash);
            }
        }

        $this->destroyCurrentSession();

        $this->redirect('/');
    }

    public function register(): void
    {
        $this->redirectIfAuthenticated();

        $this->render('register', [
            'pageTitle' => $this->t('auth.register_page_title'),
        ]);
    }

    public function registerPost(): void
    {
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $this->redirectIfAuthenticated();

        $username = trim((string) ($_POST['username'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');
        $errors = [];

        $usernameLength = mb_strlen($username);
        if ($usernameLength < 3 || $usernameLength > 50) {
            $errors[] = $this->t('auth.username_length');
        }

        if ($email === '' || mb_strlen($email) > self::MAX_EMAIL_LENGTH || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = $this->t('auth.email_invalid');
        }

        $passwordLength = mb_strlen($password);
        if ($passwordLength < self::MIN_PASSWORD_LENGTH) {
            $errors[] = $this->t('auth.password_min');
        } elseif ($passwordLength > self::MAX_PASSWORD_LENGTH) {
            $errors[] = $this->t('auth.password_max');
        }

        if ($password !== $passwordConfirm) {
            $errors[] = $this->t('auth.passwords_mismatch');
        }

        if ($errors === []) {
            if ($this->getUserRepository()->findByUsername($username) !== null) {
                $errors[] = $this->t('auth.username_taken');
            }

            if ($this->getUserRepository()->findByEmail($email) !== null) {
                $errors[] = $this->t('auth.email_exists');
            }
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->render('register', [
                'pageTitle' => $this->t('auth.register_page_title'),
                'errors' => $errors,
                'old' => [
                    'username' => $username,
                    'email' => $email,
                ],
            ]);
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $code = $this->verificationCodeService->generateCode();
        $codeHash = $this->verificationCodeService->hashCode($code);
        $expiresAt = $this->verificationCodeService->expiresAt();

        $pendingId = $this->pendingRegistrationRepository->upsert(
            $username,
            $email,
            $passwordHash,
            $codeHash,
            $expiresAt,
        );

        $mailSent = $this->mailService->sendRegistrationCode(
            $email,
            $username,
            $code,
            $this->verificationCodeService->ttlMinutes(),
            $this->currentLocale(),
        );

        if (!$mailSent) {
            $this->pendingRegistrationRepository->deleteById($pendingId);

            http_response_code(503);
            $this->render('register', [
                'pageTitle' => $this->t('auth.register_page_title'),
                'errors' => [$this->t('auth.mail_send_failed')],
                'old' => [
                    'username' => $username,
                    'email' => $email,
                ],
            ]);
            return;
        }

        $this->ensureSession();
        $_SESSION['pending_verification_email'] = $email;

        $this->setFlash(
            'verify_info',
            $this->t('auth.verify_code_sent'),
        );
        $this->redirect('/verify-email');
    }

    public function verifyEmail(): void
    {
        $this->redirectIfAuthenticated();
        $this->ensureSession();

        $pendingEmail = (string) ($_SESSION['pending_verification_email'] ?? '');

        $this->render('verify-email', [
            'pageTitle' => $this->t('auth.verify_page_title'),
            'flashMessage' => $this->pullFlash('verify_info'),
            'warningMessage' => $this->pullFlash('verify_warning'),
            'old' => [
                'email' => $pendingEmail,
            ],
        ]);
    }

    public function verifyEmailPost(): void
    {
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $this->redirectIfAuthenticated();
        $this->ensureSession();

        $sessionEmail = (string) ($_SESSION['pending_verification_email'] ?? '');
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? $sessionEmail)));
        $code = $this->verificationCodeService->normalizeCode((string) ($_POST['code'] ?? ''));
        $errors = [];

        if ($email === '' || mb_strlen($email) > self::MAX_EMAIL_LENGTH || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = $this->t('auth.email_invalid');
        }

        if (!$this->verificationCodeService->isValidFormat($code)) {
            $errors[] = $this->t('auth.verify_code_invalid_format');
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->render('verify-email', [
                'pageTitle' => $this->t('auth.verify_page_title'),
                'errors' => $errors,
                'old' => ['email' => $email],
            ]);
            return;
        }

        $pending = $this->pendingRegistrationRepository->findByEmail($email);
        if ($pending === null) {
            http_response_code(422);
            $this->render('verify-email', [
                'pageTitle' => $this->t('auth.verify_page_title'),
                'errors' => [$this->t('auth.verify_no_pending')],
                'old' => ['email' => $email],
            ]);
            return;
        }

        if ($this->verificationCodeService->isExpired($pending->expiresAt())) {
            $this->pendingRegistrationRepository->deleteById($pending->id());
            unset($_SESSION['pending_verification_email']);

            http_response_code(422);
            $this->render('verify-email', [
                'pageTitle' => $this->t('auth.verify_page_title'),
                'errors' => [$this->t('auth.verify_code_expired')],
                'old' => ['email' => $email],
            ]);
            return;
        }

        if (!$this->verificationCodeService->hasAttemptsRemaining($pending->attempts())) {
            http_response_code(422);
            $this->render('verify-email', [
                'pageTitle' => $this->t('auth.verify_page_title'),
                'errors' => [$this->t('auth.verify_too_many_attempts')],
                'old' => ['email' => $email],
            ]);
            return;
        }

        if (!$this->verificationCodeService->verifyHash($code, $pending->codeHash())) {
            $attempts = $this->pendingRegistrationRepository->incrementAttempts($pending->id());
            $remaining = max(0, $this->verificationCodeService->maxAttempts() - $attempts);
            $message = $remaining > 0
                ? $this->tc('auth.verify_attempts_remaining', $remaining)
                : $this->t('auth.verify_max_attempts_reached');

            http_response_code(422);
            $this->render('verify-email', [
                'pageTitle' => $this->t('auth.verify_page_title'),
                'errors' => [$message],
                'old' => ['email' => $email],
            ]);
            return;
        }

        try {
            $this->pendingRegistrationRepository->activateAccount($pending, 'dm');
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23505') {
                $this->pendingRegistrationRepository->deleteById($pending->id());
                unset($_SESSION['pending_verification_email']);

                http_response_code(422);
                $this->render('verify-email', [
                    'pageTitle' => $this->t('auth.verify_page_title'),
                    'errors' => [$this->t('auth.verify_account_conflict')],
                    'old' => ['email' => $email],
                ]);
                return;
            }

            throw $exception;
        }

        unset($_SESSION['pending_verification_email']);

        $welcomeSent = $this->mailService->sendWelcomeEmail(
            $pending->email(),
            $pending->username(),
            $this->currentLocale(),
        );
        if ($welcomeSent) {
            $this->setFlash('auth_success', $this->t('auth.verify_success'));
        } else {
            $this->setFlash('auth_warning', $this->t('auth.verify_success_welcome_warning'));
        }

        $this->redirect('/login');
    }

    public function resendVerificationCodePost(): void
    {
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $this->redirectIfAuthenticated();
        $this->ensureSession();

        $sessionEmail = (string) ($_SESSION['pending_verification_email'] ?? '');
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? $sessionEmail)));

        if ($email === '' || mb_strlen($email) > self::MAX_EMAIL_LENGTH || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            http_response_code(422);
            $this->render('verify-email', [
                'pageTitle' => $this->t('auth.verify_page_title'),
                'errors' => [$this->t('auth.email_invalid')],
                'old' => ['email' => $email],
            ]);
            return;
        }

        $pending = $this->pendingRegistrationRepository->findByEmail($email);
        if ($pending === null) {
            http_response_code(422);
            $this->render('verify-email', [
                'pageTitle' => $this->t('auth.verify_page_title'),
                'errors' => [$this->t('auth.verify_no_pending_resend')],
                'old' => ['email' => $email],
            ]);
            return;
        }

        $cooldownSeconds = $this->verificationCodeService->resendCooldownRemainingSeconds($pending->lastSentAt());
        if ($cooldownSeconds > 0) {
            http_response_code(429);
            if (!headers_sent()) {
                header('Retry-After: ' . $cooldownSeconds);
            }

            $this->render('verify-email', [
                'pageTitle' => $this->t('auth.verify_page_title'),
                'errors' => [
                    $this->tc('auth.resend_cooldown', $cooldownSeconds),
                ],
                'old' => ['email' => $email],
            ]);
            return;
        }

        $newCode = $this->verificationCodeService->generateCode();
        $newCodeHash = $this->verificationCodeService->hashCode($newCode);
        $newExpiresAt = $this->verificationCodeService->expiresAt();

        $mailSent = $this->mailService->sendRegistrationCode(
            $pending->email(),
            $pending->username(),
            $newCode,
            $this->verificationCodeService->ttlMinutes(),
            $this->currentLocale(),
        );

        $_SESSION['pending_verification_email'] = $pending->email();

        if (!$mailSent) {
            $this->setFlash('verify_warning', $this->t('auth.resend_mail_warning'));
            $this->redirect('/verify-email');
        }

        $this->pendingRegistrationRepository->updateCode($pending->id(), $newCodeHash, $newExpiresAt);
        $this->setFlash('verify_info', $this->t('auth.resend_success'));
        $this->redirect('/verify-email');
    }

    public function forgotPassword(): void
    {
        $this->redirectIfAuthenticated();

        $this->render('forgot-password', [
            'pageTitle' => $this->t('auth.forgot_page_title'),
        ]);
    }

    public function forgotPasswordPost(): void
    {
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $this->redirectIfAuthenticated();
        $this->ensureSession();

        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $errors = [];

        if ($email === '' || mb_strlen($email) > self::MAX_EMAIL_LENGTH || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = $this->t('auth.email_invalid');
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->render('forgot-password', [
                'pageTitle' => $this->t('auth.forgot_page_title'),
                'errors' => $errors,
                'old' => ['email' => $email],
            ]);
            return;
        }

        $_SESSION['password_reset_email'] = $email;

        $user = $this->getUserRepository()->findByEmail($email);
        if ($user !== null) {
            $latestToken = $this->passwordResetTokenRepository->findLatestActiveByUserId($user->id());
            $cooldownSeconds = $latestToken !== null
                ? $this->verificationCodeService->resendCooldownRemainingSeconds($latestToken->createdAt())
                : 0;

            if ($cooldownSeconds === 0) {
                $code = $this->verificationCodeService->generateCode();
                $codeHash = $this->verificationCodeService->hashCode($code);
                $expiresAt = $this->verificationCodeService->expiresAt();

                $mailSent = $this->mailService->sendPasswordResetCode(
                    $user->email(),
                    $user->username(),
                    $code,
                    $this->verificationCodeService->ttlMinutes(),
                    $this->currentLocale(),
                );

                if ($mailSent) {
                    $this->passwordResetTokenRepository->replaceForUser($user->id(), $codeHash, $expiresAt);
                }
            }
        }

        $this->setFlash('reset_info', $this->t('auth.reset_code_sent'));
        $this->redirect('/reset-password');
    }

    public function resetPassword(): void
    {
        $this->redirectIfAuthenticated();
        $this->ensureSession();

        $this->render('reset-password', [
            'pageTitle' => $this->t('auth.reset_page_title'),
            'flashMessage' => $this->pullFlash('reset_info'),
            'old' => [
                'email' => (string) ($_SESSION['password_reset_email'] ?? ''),
            ],
        ]);
    }

    public function resetPasswordPost(): void
    {
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $this->redirectIfAuthenticated();
        $this->ensureSession();

        $sessionEmail = (string) ($_SESSION['password_reset_email'] ?? '');
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? $sessionEmail)));
        $code = $this->verificationCodeService->normalizeCode((string) ($_POST['code'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');
        $errors = [];

        if ($email === '' || mb_strlen($email) > self::MAX_EMAIL_LENGTH || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = $this->t('auth.email_invalid');
        }

        if (!$this->verificationCodeService->isValidFormat($code)) {
            $errors[] = $this->t('auth.reset_code_invalid_format');
        }

        $passwordLength = mb_strlen($password);
        if ($passwordLength < self::MIN_PASSWORD_LENGTH) {
            $errors[] = $this->t('auth.password_min');
        } elseif ($passwordLength > self::MAX_PASSWORD_LENGTH) {
            $errors[] = $this->t('auth.password_max');
        }

        if ($password !== $passwordConfirm) {
            $errors[] = $this->t('auth.passwords_mismatch');
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->render('reset-password', [
                'pageTitle' => $this->t('auth.reset_page_title'),
                'errors' => $errors,
                'old' => ['email' => $email],
            ]);
            return;
        }

        $uniformError = $this->t('auth.reset_invalid_or_expired');

        $user = $this->getUserRepository()->findByEmail($email);
        $token = $user !== null
            ? $this->passwordResetTokenRepository->findLatestActiveByUserId($user->id())
            : null;

        if (
            $user === null
            || $token === null
            || $token->isUsed()
            || $this->verificationCodeService->isExpired($token->expiresAt())
            || !$this->verificationCodeService->hasAttemptsRemaining($token->attempts())
        ) {
            http_response_code(422);
            $this->render('reset-password', [
                'pageTitle' => $this->t('auth.reset_page_title'),
                'errors' => [$uniformError],
                'old' => ['email' => $email],
            ]);
            return;
        }

        if (!$this->verificationCodeService->verifyHash($code, $token->codeHash())) {
            $this->passwordResetTokenRepository->incrementAttempts($token->id());

            http_response_code(422);
            $this->render('reset-password', [
                'pageTitle' => $this->t('auth.reset_page_title'),
                'errors' => [$uniformError],
                'old' => ['email' => $email],
            ]);
            return;
        }

        $newPasswordHash = password_hash($password, PASSWORD_DEFAULT);
        $this->passwordResetTokenRepository->completePasswordReset($token->id(), $user->id(), $newPasswordHash);

        unset($_SESSION['password_reset_email']);
        $this->loginRateLimiter->clear($this->getClientIp(), $user->email());

        $this->setFlash('auth_success', $this->t('auth.reset_success'));
        $this->redirect('/login');
    }
}
