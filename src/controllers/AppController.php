<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Campaign;
use App\Model\Character;
use App\Repository\CharacterRepository;
use App\Repository\UserRepository;

abstract class AppController
{
    protected ?CharacterRepository $characterRepository = null;
    protected ?UserRepository $userRepository = null;

    public function __construct(
        ?CharacterRepository $characterRepository = null,
        ?UserRepository $userRepository = null,
    ) {
        $this->characterRepository = $characterRepository;
        $this->userRepository = $userRepository;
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
        $userName = $isLoggedIn ? (string) ($currentUser['name'] ?? 'Adventurer') : 'User not logged in';
        $guestCampaignId = ($userRole === 'guest') ? $this->getGuestCampaignId() : null;

        $globalVariables = [
            'isLoggedIn' => $isLoggedIn,
            'userRole' => $userRole,
            'userName' => $userName,
            'guestCampaignId' => $guestCampaignId,
            'csrfToken' => $this->csrfToken(),
            'isAdmin' => $this->isAdmin(),
            'assetUrl' => fn (string $path): string => $this->assetUrl($path),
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

        $label = $primaryLabel !== '' ? $primaryLabel : 'Adventurer';

        return $label . ' Lvl ' . $character->level();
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
                'error' => 'Invalid or missing CSRF token.',
            ], 403);

            return false;
        }

        $this->renderForbidden('Your session or form token has expired. Please refresh the page and try again.');

        return false;
    }

    protected function renderForbidden(
        string $message = 'You do not have permission to access this resource.',
        int $statusCode = 403,
        string $title = 'Access Denied',
    ): void {
        http_response_code($statusCode);
        $this->render('forbidden', [
            'pageTitle' => $title,
            'errorCode' => $statusCode,
            'errorTitle' => $title,
            'errorMessage' => $message,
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

    protected function resetSessionForLoginRedirect(?string $warningFlash = null): void
    {
        $this->ensureSession();

        $_SESSION = [];
        session_regenerate_id(true);
        $this->applySessionCookieLifetime(0);

        if ($warningFlash !== null && $warningFlash !== '') {
            $this->setFlash('auth_warning', $warningFlash);
        }
    }

    protected function requireAuthenticated(bool $asJson = false): void
    {
        $this->sendNoStoreHeaders();

        $role = $this->getUserRole();
        if ($role !== null) {
            if ($role === 'guest') {
                return;
            }

            $userId = $this->getCurrentUserId();
            $user = $userId !== null ? $this->getUserRepository()->findById($userId) : null;

            if ($user !== null && !$user->isBlocked()) {
                return;
            }

            $isBlocked = $user !== null && $user->isBlocked();
            $message = $isBlocked
                ? 'This account has been suspended by an administrator.'
                : 'Your session is no longer valid. Please sign in again.';
            $statusCode = $isBlocked ? 403 : 401;

            if ($asJson) {
                $this->resetSessionForLoginRedirect($message);
                $this->jsonResponse([
                    'ok' => false,
                    'error' => $message,
                    'session_revoked' => true,
                ], $statusCode);
                exit;
            }

            if ($this->isPost()) {
                $this->destroyCurrentSession();
                $this->renderForbidden(
                    $message,
                    $statusCode,
                    $isBlocked ? 'Account Suspended' : 'Authentication Required',
                );
                exit;
            }

            $this->resetSessionForLoginRedirect($message);
            $this->redirect('/login');
        }

        if ($asJson) {
            $this->jsonResponse([
                'ok' => false,
                'error' => 'Authentication required.',
            ], 401);
            exit;
        }

        if ($this->isPost()) {
            $this->renderForbidden('Authentication required. Please sign in to continue.', 401, 'Authentication Required');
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
                'error' => 'Forbidden.',
            ], 403);
            exit;
        }

        if ($this->isPost()) {
            $this->renderForbidden('Only Dungeon Masters can perform this action.');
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
                'error' => 'Administrator access required.',
            ], 403);
            exit;
        }

        $this->renderForbidden('Administrator access is required to view this page.');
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