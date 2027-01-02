<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Campaign;
use App\Model\Character;
use App\Model\GuestSession;
use App\Repository\CharacterRepository;
use App\Repository\GuestSessionRepository;
use App\Repository\UserRepository;
use App\Service\Translator;

abstract class AppController
{
    protected ?CharacterRepository $characterRepository = null;
    protected ?UserRepository $userRepository = null;
    protected ?Translator $translator = null;
    protected ?GuestSessionRepository $guestSessionRepository = null;

    public function __construct(
        ?CharacterRepository $characterRepository = null,
        ?UserRepository $userRepository = null,
        ?Translator $translator = null,
        ?GuestSessionRepository $guestSessionRepository = null,
    ) {
        $this->characterRepository = $characterRepository;
        $this->userRepository = $userRepository;
        $this->translator = $translator;
        $this->guestSessionRepository = $guestSessionRepository;
    }

    protected function resolveLocale(): string
    {
        $this->ensureSession();

        $sessionLocale = $_SESSION['lang'] ?? null;
        if (is_string($sessionLocale) && Translator::isSupported($sessionLocale)) {
            return Translator::normalizeLocale($sessionLocale);
        }

        $cookieLocale = $_COOKIE[Translator::COOKIE_NAME] ?? null;
        if (is_string($cookieLocale) && Translator::isSupported($cookieLocale)) {
            $normalized = Translator::normalizeLocale($cookieLocale);
            $_SESSION['lang'] = $normalized;
            return $normalized;
        }

        return Translator::DEFAULT_LOCALE;
    }

    protected function getTranslator(): Translator
    {
        if ($this->translator === null) {
            $this->translator = new Translator($this->resolveLocale());
        }

        return $this->translator;
    }

    protected function currentLocale(): string
    {
        return $this->getTranslator()->locale();
    }

    /**
     * @param array<string, string|int|float> $params
     */
    protected function t(string $key, array $params = []): string
    {
        return $this->getTranslator()->trans($key, $params);
    }

    /**
     * @param array<string, string|int|float> $params
     */
    protected function tc(string $key, int $count, array $params = []): string
    {
        return $this->getTranslator()->choice($key, $count, $params);
    }

    protected function setLocalePreference(string $locale): string
    {
        $this->ensureSession();

        $normalized = Translator::normalizeLocale($locale);
        $_SESSION['lang'] = $normalized;

        if (!headers_sent()) {
            setcookie(Translator::COOKIE_NAME, $normalized, [
                'expires' => time() + Translator::COOKIE_LIFETIME,
                'path' => '/',
                'secure' => $this->isHttpsRequest(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        $this->translator = new Translator($normalized);

        return $normalized;
    }

    protected function sanitizeRedirectPath(string $rawPath): string
    {
        $trimmed = trim($rawPath);
        if ($trimmed === '' || !str_starts_with($trimmed, '/')) {
            return '/';
        }

        if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '/\\')) {
            return '/';
        }

        if (preg_match('/[\r\n\0]/', $trimmed) === 1) {
            return '/';
        }

        $parsedPath = parse_url($trimmed, PHP_URL_PATH);
        if (!is_string($parsedPath) || $parsedPath === '' || !str_starts_with($parsedPath, '/')) {
            return '/';
        }

        if ($parsedPath === '/locale') {
            return '/';
        }

        return $trimmed;
    }

    protected function getCharacterRepository(): CharacterRepository
    {
        if ($this->characterRepository === null) {
            $this->characterRepository = new CharacterRepository();
        }

        return $this->characterRepository;
    }

    protected function getUserRepository(): UserRepository
    {
        if ($this->userRepository === null) {
            $this->userRepository = new UserRepository();
        }

        return $this->userRepository;
    }

    protected function getGuestSessionRepository(): GuestSessionRepository
    {
        if ($this->guestSessionRepository === null) {
            $this->guestSessionRepository = new GuestSessionRepository();
        }

        return $this->guestSessionRepository;
    }

    protected function getGuestTokenHash(): ?string
    {
        $this->ensureSession();

        $token = $_SESSION['user']['guest_token'] ?? null;
        if (!is_string($token) || trim($token) === '') {
            return null;
        }

        return hash('sha256', $token);
    }

    protected function findCurrentGuestSession(): ?GuestSession
    {
        $tokenHash = $this->getGuestTokenHash();

        return $tokenHash !== null
            ? $this->getGuestSessionRepository()->findByTokenHash($tokenHash)
            : null;
    }

    protected function render(string $template, array $variables = []): void
    {
        $viewsPath = dirname(__DIR__, 2) . '/public/views';
        $templatePath = $viewsPath . '/' . $template . '.html.php';
        $layoutPath = $viewsPath . '/layout.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        $userRole = $this->getUserRole();
        $currentUser = $_SESSION['user'] ?? null;
        $isLoggedIn = $userRole !== null;
        $userName = $isLoggedIn
            ? (string) ($currentUser['name'] ?? $this->t('common.adventurer'))
            : $this->t('common.not_logged_in');
        $guestCampaignId = ($userRole === 'guest') ? $this->getGuestCampaignId() : null;
        $translator = $this->getTranslator();

        $globalVariables = [
            'isLoggedIn' => $isLoggedIn,
            'userRole' => $userRole,
            'userName' => $userName,
            'guestCampaignId' => $guestCampaignId,
            'csrfToken' => $this->csrfToken(),
            'isAdmin' => $this->isAdmin(),
            'assetUrl' => fn (string $path): string => $this->assetUrl($path),
            'currentLang' => $translator->locale(),
            'currentUri' => $this->sanitizeRedirectPath((string) ($_SERVER['REQUEST_URI'] ?? '/')),
            't' => fn (string $key, array $params = []): string => $translator->trans($key, $params),
            'tc' => fn (string $key, int $count, array $params = []): string => $translator->choice($key, $count, $params),
            'jsI18n' => fn (string $section): string => json_encode(
                $translator->section($section),
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
            ),
        ];

        extract(array_merge($globalVariables, $variables), EXTR_SKIP);

        ob_start();
        require $templatePath;
        $content = (string) ob_get_clean();

        require $layoutPath;
    }

    protected function formatPlayerSubtitle(Character $character): string
    {
        $primaryLabel = $character->primaryPath() !== ''
            ? $character->primaryPath()
            : trim($character->ancestry());

        $label = $primaryLabel !== '' ? $primaryLabel : $this->t('common.adventurer');

        return $this->t('common.level_short_format', [
            'label' => $label,
            'level' => $character->level(),
        ]);
    }

    protected function assetUrl(string $path): string
    {
        if (!str_starts_with($path, '/') || str_contains($path, '?') || str_contains($path, '..')) {
            return $path;
        }

        $fullPath = dirname(__DIR__, 2) . '/public' . $path;
        if (is_file($fullPath)) {
            $mtime = filemtime($fullPath);
            if ($mtime !== false) {
                return $path . '?v=' . (string) $mtime;
            }
        }

        return $path;
    }

    protected function isHttpsRequest(): bool
    {
        $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
        $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));

        return ($https !== '' && $https !== 'off') || $forwardedProto === 'https';
    }

    protected function getClientIp(): string
    {
        $remoteAddr = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));

        return $remoteAddr !== '' ? $remoteAddr : 'unknown';
    }

    protected function applySessionCookieLifetime(int $lifetimeSeconds): void
    {
        $this->ensureSession();

        $sessionName = session_name();
        $sessionId = session_id();
        if (!ini_get('session.use_cookies') || !is_string($sessionName) || $sessionName === '' || !is_string($sessionId) || $sessionId === '') {
            return;
        }

        setcookie($sessionName, $sessionId, [
            'expires' => $lifetimeSeconds > 0 ? time() + $lifetimeSeconds : 0,
            'path' => '/',
            'secure' => $this->isHttpsRequest(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    protected function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.use_strict_mode', '1');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $this->isHttpsRequest(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    protected function isPost(): bool
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST';
    }

    protected function csrfToken(): string
    {
        $this->ensureSession();

        $token = $_SESSION['csrf_token'] ?? null;
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $_SESSION['csrf_token'] = $token;
        }

        return $token;
    }

    protected function isCsrfTokenValid(?string $token): bool
    {
        $this->ensureSession();

        $sessionToken = $_SESSION['csrf_token'] ?? null;
        if (!is_string($sessionToken) || $sessionToken === '' || !is_string($token) || $token === '') {
            return false;
        }

        return hash_equals($sessionToken, $token);
    }

    protected function verifyCsrfOrFail(bool $asJson = false): bool
    {
        $postToken = $_POST['csrf_token'] ?? null;
        $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

        $token = (is_string($postToken) && $postToken !== '')
            ? $postToken
            : (is_string($headerToken) && $headerToken !== '' ? $headerToken : null);

        if ($this->isCsrfTokenValid($token)) {
            return true;
        }

        if ($asJson) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('errors.csrf_json'),
            ], 403);

            return false;
        }

        $this->renderForbidden($this->t('errors.csrf_page'));

        return false;
    }

    protected function renderForbidden(
        ?string $message = null,
        int $statusCode = 403,
        ?string $title = null,
    ): void {
        $resolvedTitle = $title ?? $this->t('errors.forbidden_title');
        $resolvedMessage = $message ?? $this->t('errors.forbidden_default');

        http_response_code($statusCode);
        $this->render('forbidden', [
            'pageTitle' => $resolvedTitle,
            'errorCode' => $statusCode,
            'errorTitle' => $resolvedTitle,
            'errorMessage' => $resolvedMessage,
        ]);
    }

    protected function getCurrentUserId(): ?int
    {
        $this->ensureSession();

        $userId = $_SESSION['user']['id'] ?? null;

        return is_numeric($userId) && (int) $userId > 0 ? (int) $userId : null;
    }

    protected function isAdmin(): bool
    {
        return $this->getUserRole() === 'admin';
    }

    protected function isDmOrAdmin(): bool
    {
        return in_array($this->getUserRole(), ['dm', 'admin'], true);
    }

    protected function canManageCampaign(Campaign $campaign): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $userId = $this->getCurrentUserId();

        return $userId !== null && $campaign->isOwnedBy($userId);
    }

    protected function sendNoStoreHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
        header('Expires: 0');
    }

    protected function destroyCurrentSession(): void
    {
        $this->ensureSession();

        $_SESSION = [];

        $sessionName = session_name();
        if (ini_get('session.use_cookies') && is_string($sessionName)) {
            $params = session_get_cookie_params();
            setcookie($sessionName, '', [
                'expires' => time() - 42000,
                'path' => (string) $params['path'],
                'domain' => (string) $params['domain'],
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => 'Lax',
            ]);
        }

        session_destroy();
    }

    protected function resetSessionWithFlash(string $flashKey, ?string $message = null): void
    {
        $this->ensureSession();

        $preservedLocale = $this->resolveLocale();
        $_SESSION = ['lang' => $preservedLocale];
        session_regenerate_id(true);
        $this->applySessionCookieLifetime(0);

        if ($message !== null && $message !== '') {
            $this->setFlash($flashKey, $message);
        }
    }

    protected function resetSessionForLoginRedirect(?string $warningFlash = null): void
    {
        $this->resetSessionWithFlash('auth_warning', $warningFlash);
    }

    protected function requireAuthenticated(bool $asJson = false): void
    {
        $this->sendNoStoreHeaders();

        $role = $this->getUserRole();
        if ($role !== null) {
            if ($role === 'guest') {
                $guestSession = $this->findCurrentGuestSession();
                $isValidGuestSession = $guestSession !== null
                    && $guestSession->isActive()
                    && $guestSession->campaignId() === $this->getGuestCampaignId();

                if ($isValidGuestSession) {
                    if ($guestSession->shouldTouchLastSeen()) {
                        $this->getGuestSessionRepository()->touchLastSeen($guestSession->id());
                    }

                    return;
                }

                $isKicked = $guestSession !== null && $guestSession->isKicked();
                $message = $isKicked
                    ? $this->t('errors.guest_kicked')
                    : $this->t('errors.guest_session_invalid');
                $statusCode = $isKicked ? 403 : 401;

                if ($asJson) {
                    $this->resetSessionWithFlash('join_warning', $message);
                    $this->jsonResponse([
                        'ok' => false,
                        'error' => $message,
                        'session_revoked' => true,
                        'redirect_url' => '/campaigns/join',
                    ], $statusCode);
                    exit;
                }

                if ($this->isPost()) {
                    $this->destroyCurrentSession();
                    $this->renderForbidden(
                        $message,
                        $statusCode,
                        $isKicked
                            ? $this->t('errors.guest_kicked_title')
                            : $this->t('errors.auth_required_title'),
                    );
                    exit;
                }

                $this->resetSessionWithFlash('join_warning', $message);
                $this->redirect('/campaigns/join');
            }

            $userId = $this->getCurrentUserId();
            $user = $userId !== null ? $this->getUserRepository()->findById($userId) : null;

            if ($user !== null && !$user->isBlocked()) {
                return;
            }

            $isBlocked = $user !== null && $user->isBlocked();
            $message = $isBlocked
                ? $this->t('errors.account_suspended')
                : $this->t('errors.session_invalid');
            $statusCode = $isBlocked ? 403 : 401;

            if ($asJson) {
                $this->resetSessionForLoginRedirect($message);
                $this->jsonResponse([
                    'ok' => false,
                    'error' => $message,
                    'session_revoked' => true,
                    'redirect_url' => '/login',
                ], $statusCode);
                exit;
            }

            if ($this->isPost()) {
                $this->destroyCurrentSession();
                $this->renderForbidden(
                    $message,
                    $statusCode,
                    $isBlocked
                        ? $this->t('errors.account_suspended_title')
                        : $this->t('errors.auth_required_title'),
                );
                exit;
            }

            $this->resetSessionForLoginRedirect($message);
            $this->redirect('/login');
        }

        if ($asJson) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('errors.auth_required_json'),
            ], 401);
            exit;
        }

        if ($this->isPost()) {
            $this->renderForbidden(
                $this->t('errors.auth_required_page'),
                401,
                $this->t('errors.auth_required_title'),
            );
            exit;
        }

        $this->redirect('/login');
    }

    protected function requireDm(bool $asJson = false): void
    {
        $this->requireAuthenticated($asJson);

        if ($this->isDmOrAdmin()) {
            return;
        }

        if ($asJson) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('errors.dm_only_json'),
            ], 403);
            exit;
        }

        if ($this->isPost()) {
            $this->renderForbidden($this->t('errors.dm_only_page'));
            exit;
        }

        $this->redirect('/campaigns/' . $this->getGuestCampaignId());
    }

    protected function requireAdmin(bool $asJson = false): void
    {
        $this->requireAuthenticated($asJson);

        if ($this->isAdmin()) {
            return;
        }

        if ($asJson) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('errors.admin_only_json'),
            ], 403);
            exit;
        }

        $this->renderForbidden($this->t('errors.admin_only_page'));
        exit;
    }

    protected function getUserRole(): ?string
    {
        $this->ensureSession();

        $currentUser = $_SESSION['user'] ?? null;
        if (!is_array($currentUser)) {
            return null;
        }

        return (string) ($currentUser['role'] ?? 'dm');
    }

    protected function getGuestCampaignId(): int
    {
        $this->ensureSession();

        return (int) ($_SESSION['user']['campaign_id'] ?? 1);
    }

    protected function getGuestCharacterId(): ?int
    {
        $this->ensureSession();

        $characterId = $_SESSION['user']['character_id'] ?? null;

        return is_numeric($characterId) && (int) $characterId > 0 ? (int) $characterId : null;
    }

    protected function setGuestCharacterId(?int $characterId): void
    {
        $this->ensureSession();

        if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
            $_SESSION['user']['character_id'] = ($characterId !== null && $characterId > 0) ? $characterId : null;
        }
    }

    protected function resolveGuestCharacterId(int $campaignId): int
    {
        $existingId = $this->getGuestCharacterId();
        $characterRepository = $this->getCharacterRepository();

        if ($existingId !== null && $characterRepository->existsInCampaign($campaignId, $existingId)) {
            return $existingId;
        }

        $guestName = trim((string) ($_SESSION['user']['name'] ?? 'Adventurer'));
        $characterId = $characterRepository->findOrCreateForPlayer(
            $campaignId,
            $guestName !== '' ? $guestName : 'Adventurer',
        );

        $this->setGuestCharacterId($characterId);

        $guestSession = $this->findCurrentGuestSession();
        if ($guestSession !== null && $guestSession->isActive() && $guestSession->characterId() !== $characterId) {
            $this->getGuestSessionRepository()->updateCharacterId($guestSession->id(), $characterId);
        }

        return $characterId;
    }

    protected function rememberLastDmCampaignId(int $campaignId): void
    {
        if (!$this->isDmOrAdmin()) {
            return;
        }

        $this->ensureSession();
        $_SESSION['last_dm_campaign_id'] = $campaignId;
    }

    protected function getLastDmCampaignId(): ?int
    {
        $this->ensureSession();

        $lastCampaignId = $_SESSION['last_dm_campaign_id'] ?? null;

        return is_int($lastCampaignId) && $lastCampaignId > 0 ? $lastCampaignId : null;
    }

    protected function redirectIfAuthenticated(): void
    {
        $role = $this->getUserRole();

        if ($this->isDmOrAdmin()) {
            $userId = $this->getCurrentUserId();
            $user = $userId !== null ? $this->getUserRepository()->findById($userId) : null;

            if ($user === null || $user->isBlocked()) {
                $this->ensureSession();
                unset($_SESSION['user']);
                session_regenerate_id(true);
                $this->applySessionCookieLifetime(0);
                return;
            }

            $this->redirect('/campaigns');
        }

        if ($role === 'guest') {
            $guestSession = $this->findCurrentGuestSession();
            if (
                $guestSession === null
                || !$guestSession->isActive()
                || $guestSession->campaignId() !== $this->getGuestCampaignId()
            ) {
                $isKicked = $guestSession !== null && $guestSession->isKicked();
                $this->resetSessionWithFlash(
                    'join_warning',
                    ($isKicked && !$this->isPost()) ? $this->t('errors.guest_kicked') : null,
                );
                return;
            }

            $this->redirect('/campaigns/' . $this->getGuestCampaignId());
        }
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);
        exit;
    }

    protected function jsonResponse(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    protected function noContent(): void
    {
        http_response_code(204);
    }

    protected function setFlash(string $key, string $message): void
    {
        $this->ensureSession();
        $_SESSION['_flash'][$key] = $message;
    }

    protected function pullFlash(string $key): ?string
    {
        $this->ensureSession();
        $value = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);

        return is_string($value) && $value !== '' ? $value : null;
    }
}