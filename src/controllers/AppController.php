<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\CharacterRepository;

abstract class AppController
{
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
        ];

        extract(array_merge($globalVariables, $variables), EXTR_SKIP);

        ob_start();
        require $templatePath;
        $content = (string) ob_get_clean();

        require $layoutPath;
    }

    protected function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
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
        $characterRepository = new CharacterRepository();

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
        if ($this->getUserRole() === 'guest') {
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

        if ($role === 'dm') {
            $this->redirect('/campaigns');
        }

        if ($role === 'guest') {
            $this->redirect('/campaigns/' . $this->getGuestCampaignId());
        }
    }

    protected function forbidGuest(): void
    {
        if ($this->getUserRole() === 'guest') {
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
        echo json_encode($payload, JSON_THROW_ON_ERROR);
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