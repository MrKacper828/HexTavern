<?php

declare(strict_types=1);

namespace App\Controller;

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
    ) {
        parent::__construct(null, $userRepository ?? new UserRepository());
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
            'pageTitle' => 'Logowanie do konta',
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
                'pageTitle' => 'Logowanie do konta',
                'errors' => [
                    sprintf(
                        'Too many failed login attempts. Please try again in %d minute%s.',
                        $waitMinutes,
                        $waitMinutes === 1 ? '' : 's',
                    ),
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
                'pageTitle' => 'Logowanie do konta',
                'errors' => ['Invalid email or password.'],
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
                'pageTitle' => 'Logowanie do konta',
                'errors' => ['This account has been suspended by an administrator.'],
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

        $this->destroyCurrentSession();

        $this->redirect('/');
    }

    public function register(): void
    {
        $this->redirectIfAuthenticated();

        $this->render('register', [
            'pageTitle' => 'Rejestracja konta',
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
            $errors[] = 'Username must be between 3 and 50 characters.';
        }

        if ($email === '' || mb_strlen($email) > self::MAX_EMAIL_LENGTH || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Please enter a valid email address (max 255 characters).';
        }

        $passwordLength = mb_strlen($password);
        if ($passwordLength < self::MIN_PASSWORD_LENGTH) {
            $errors[] = 'Password must be at least 8 characters long.';
        } elseif ($passwordLength > self::MAX_PASSWORD_LENGTH) {
            $errors[] = 'Password cannot exceed 128 characters.';
        }

        if ($password !== $passwordConfirm) {
            $errors[] = 'Passwords do not match.';
        }

        if ($errors === []) {
            if ($this->getUserRepository()->findByUsername($username) !== null) {
                $errors[] = 'This username is already taken.';
            }

            if ($this->getUserRepository()->findByEmail($email) !== null) {
                $errors[] = 'An account with this email already exists.';
            }
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->render('register', [
                'pageTitle' => 'Rejestracja konta',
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
        );

        if (!$mailSent) {
            $this->pendingRegistrationRepository->deleteById($pendingId);

            http_response_code(503);
            $this->render('register', [
                'pageTitle' => 'Rejestracja konta',
                'errors' => ['We could not send the verification email right now. Please try again in a moment.'],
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
            'We sent a 6-digit verification code to your email address. Enter it below to activate your account.',
        );
        $this->redirect('/verify-email');
    }

    public function verifyEmail(): void
    {
        $this->redirectIfAuthenticated();
        $this->ensureSession();

        $pendingEmail = (string) ($_SESSION['pending_verification_email'] ?? '');

        $this->render('verify-email', [
            'pageTitle' => 'Verify Your Email',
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
            $errors[] = 'Please enter a valid email address (max 255 characters).';
        }

        if (!$this->verificationCodeService->isValidFormat($code)) {
            $errors[] = 'Please enter a valid 6-digit verification code.';
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->render('verify-email', [
                'pageTitle' => 'Verify Your Email',
                'errors' => $errors,
                'old' => ['email' => $email],
            ]);
            return;
        }

        $pending = $this->pendingRegistrationRepository->findByEmail($email);
        if ($pending === null) {
            http_response_code(422);
            $this->render('verify-email', [
                'pageTitle' => 'Verify Your Email',
                'errors' => ['No pending registration was found for this email. Please register again or sign in.'],
                'old' => ['email' => $email],
            ]);
            return;
        }

        if ($this->verificationCodeService->isExpired($pending->expiresAt())) {
            $this->pendingRegistrationRepository->deleteById($pending->id());
            unset($_SESSION['pending_verification_email']);

            http_response_code(422);
            $this->render('verify-email', [
                'pageTitle' => 'Verify Your Email',
                'errors' => ['This verification code has expired. Please register again to receive a new code.'],
                'old' => ['email' => $email],
            ]);
            return;
        }

        if (!$this->verificationCodeService->hasAttemptsRemaining($pending->attempts())) {
            http_response_code(422);
            $this->render('verify-email', [
                'pageTitle' => 'Verify Your Email',
                'errors' => ['Too many invalid attempts. Please request a new verification code.'],
                'old' => ['email' => $email],
            ]);
            return;
        }

        if (!$this->verificationCodeService->verifyHash($code, $pending->codeHash())) {
            $attempts = $this->pendingRegistrationRepository->incrementAttempts($pending->id());
            $remaining = max(0, $this->verificationCodeService->maxAttempts() - $attempts);
            $message = $remaining > 0
                ? sprintf(
                    'Invalid verification code. %d attempt%s remaining.',
                    $remaining,
                    $remaining === 1 ? '' : 's',
                )
                : 'Invalid verification code. Maximum attempts reached. Please request a new verification code.';

            http_response_code(422);
            $this->render('verify-email', [
                'pageTitle' => 'Verify Your Email',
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
                    'pageTitle' => 'Verify Your Email',
                    'errors' => ['An account with this username or email already exists. Please sign in or register with different details.'],
                    'old' => ['email' => $email],
                ]);
                return;
            }

            throw $exception;
        }

        unset($_SESSION['pending_verification_email']);

        $welcomeSent = $this->mailService->sendWelcomeEmail($pending->email(), $pending->username());
        if ($welcomeSent) {
            $this->setFlash('auth_success', 'Email verified and account created. You can now sign in.');
        } else {
            $this->setFlash(
                'auth_warning',
                'Email verified and account created. You can now sign in, though the welcome email could not be sent right now.',
            );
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
                'pageTitle' => 'Verify Your Email',
                'errors' => ['Please enter a valid email address (max 255 characters).'],
                'old' => ['email' => $email],
            ]);
            return;
        }

        $pending = $this->pendingRegistrationRepository->findByEmail($email);
        if ($pending === null) {
            http_response_code(422);
            $this->render('verify-email', [
                'pageTitle' => 'Verify Your Email',
                'errors' => ['No pending registration was found for this email. Please register again.'],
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
                'pageTitle' => 'Verify Your Email',
                'errors' => [
                    sprintf(
                        'Please wait %d second%s before requesting another verification code.',
                        $cooldownSeconds,
                        $cooldownSeconds === 1 ? '' : 's',
                    ),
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
        );

        $_SESSION['pending_verification_email'] = $pending->email();

        if (!$mailSent) {
            $this->setFlash(
                'verify_warning',
                'We could not send a new verification email right now. Your previous code remains valid if it has not expired.',
            );
            $this->redirect('/verify-email');
        }

        $this->pendingRegistrationRepository->updateCode($pending->id(), $newCodeHash, $newExpiresAt);
        $this->setFlash('verify_info', 'A new 6-digit verification code has been sent to your email.');
        $this->redirect('/verify-email');
    }

    public function forgotPassword(): void
    {
        $this->redirectIfAuthenticated();

        $this->render('forgot-password', [
            'pageTitle' => 'Odzyskiwanie hasła',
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
            $errors[] = 'Please enter a valid email address (max 255 characters).';
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->render('forgot-password', [
                'pageTitle' => 'Odzyskiwanie hasła',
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
                );

                if ($mailSent) {
                    $this->passwordResetTokenRepository->replaceForUser($user->id(), $codeHash, $expiresAt);
                }
            }
        }

        $this->setFlash(
            'reset_info',
            'If an account with that email exists, a 6-digit reset code has been sent. Please check your inbox.',
        );
        $this->redirect('/reset-password');
    }

    public function resetPassword(): void
    {
        $this->redirectIfAuthenticated();
        $this->ensureSession();

        $this->render('reset-password', [
            'pageTitle' => 'Ustawienie nowego hasła',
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
            $errors[] = 'Please enter a valid email address (max 255 characters).';
        }

        if (!$this->verificationCodeService->isValidFormat($code)) {
            $errors[] = 'Please enter a valid 6-digit reset code.';
        }

        $passwordLength = mb_strlen($password);
        if ($passwordLength < self::MIN_PASSWORD_LENGTH) {
            $errors[] = 'Password must be at least 8 characters long.';
        } elseif ($passwordLength > self::MAX_PASSWORD_LENGTH) {
            $errors[] = 'Password cannot exceed 128 characters.';
        }

        if ($password !== $passwordConfirm) {
            $errors[] = 'Passwords do not match.';
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->render('reset-password', [
                'pageTitle' => 'Ustawienie nowego hasła',
                'errors' => $errors,
                'old' => ['email' => $email],
            ]);
            return;
        }

        $uniformError = 'Invalid or expired reset code. Please request a new one.';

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
                'pageTitle' => 'Ustawienie nowego hasła',
                'errors' => [$uniformError],
                'old' => ['email' => $email],
            ]);
            return;
        }

        if (!$this->verificationCodeService->verifyHash($code, $token->codeHash())) {
            $this->passwordResetTokenRepository->incrementAttempts($token->id());

            http_response_code(422);
            $this->render('reset-password', [
                'pageTitle' => 'Ustawienie nowego hasła',
                'errors' => [$uniformError],
                'old' => ['email' => $email],
            ]);
            return;
        }

        $newPasswordHash = password_hash($password, PASSWORD_DEFAULT);
        $this->passwordResetTokenRepository->completePasswordReset($token->id(), $user->id(), $newPasswordHash);

        unset($_SESSION['password_reset_email']);
        $this->loginRateLimiter->clear($this->getClientIp(), $user->email());

        $this->setFlash('auth_success', 'Your password has been updated. You can now sign in with your new password.');
        $this->redirect('/login');
    }
}