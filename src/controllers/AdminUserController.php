<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Repository\CharacterRepository;
use App\Repository\GuestSessionRepository;
use App\Repository\UserRepository;
use JsonException;
use PDOException;

final class AdminUserController extends AppController
{
    public function __construct(
        ?UserRepository $userRepository = null,
        ?CharacterRepository $characterRepository = null,
        ?GuestSessionRepository $guestSessionRepository = null,
    ) {
        parent::__construct($characterRepository, $userRepository ?? new UserRepository(), null, $guestSessionRepository);
    }

    public function index(): void
    {
        $this->requireAdmin();

        $this->render('admin-users', [
            'pageTitle' => $this->t('admin.page_title'),
            'currentUserId' => $this->getCurrentUserId(),
        ]);
    }

    public function listUsers(): void
    {
        $this->requireAdmin(true);

        $rows = $this->getUserRepository()->findAllWithCampaignCounts();
        $users = array_map(
            fn (array $row): array => $this->serializeUser($row['user'], (int) $row['campaign_count']),
            $rows,
        );

        $this->jsonResponse([
            'ok' => true,
            'current_user_id' => $this->getCurrentUserId(),
            'users' => $users,
        ]);
    }

    public function toggleBlock(int $id): void
    {
        $this->requireAdmin(true);

        if (!$this->verifyCsrfOrFail(true)) {
            return;
        }

        $currentUserId = $this->getCurrentUserId();
        if ($currentUserId !== null && $id === $currentUserId) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('admin.error_self_block'),
            ], 422);
            return;
        }

        $existing = $this->getUserRepository()->findById($id);
        if ($existing === null) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('admin.error_user_not_found'),
            ], 404);
            return;
        }

        $rawBody = trim((string) file_get_contents('php://input'));
        $targetBlocked = !$existing->isBlocked();

        if ($rawBody !== '') {
            try {
                $payload = json_decode($rawBody, true, 16, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $this->jsonResponse([
                    'ok' => false,
                    'error' => $this->t('admin.error_invalid_json'),
                ], 400);
                return;
            }

            if (!is_array($payload)) {
                $this->jsonResponse([
                    'ok' => false,
                    'error' => $this->t('admin.error_invalid_json'),
                ], 400);
                return;
            }

            if (array_key_exists('is_blocked', $payload)) {
                if (!is_bool($payload['is_blocked'])) {
                    $this->jsonResponse([
                        'ok' => false,
                        'error' => $this->t('admin.error_is_blocked_bool'),
                    ], 422);
                    return;
                }

                $targetBlocked = $payload['is_blocked'];
            }
        }

        $updated = $this->getUserRepository()->setBlocked($id, $targetBlocked);
        if ($updated === null) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('admin.error_user_not_found'),
            ], 404);
            return;
        }

        $campaignCount = $this->getUserRepository()->countCampaignsByUserId($id);

        error_log(sprintf(
            '[HexTavern][Admin] Admin #%d %s user #%d (%s)',
            $currentUserId ?? 0,
            $updated->isBlocked() ? 'suspended' : 'reactivated',
            $updated->id(),
            $this->sanitizeForLog($updated->username()),
        ));

        $this->jsonResponse([
            'ok' => true,
            'message' => $updated->isBlocked()
                ? $this->t('admin.message_suspended', ['username' => $updated->username()])
                : $this->t('admin.message_reactivated', ['username' => $updated->username()]),
            'user' => $this->serializeUser($updated, $campaignCount),
        ]);
    }

    public function deleteUser(int $id): void
    {
        $this->requireAdmin(true);

        if (!$this->verifyCsrfOrFail(true)) {
            return;
        }

        $currentUserId = $this->getCurrentUserId();
        if ($currentUserId !== null && $id === $currentUserId) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('admin.error_self_delete'),
            ], 422);
            return;
        }

        $existing = $this->getUserRepository()->findById($id);
        if ($existing === null) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('admin.error_user_not_found'),
            ], 404);
            return;
        }

        if ($this->getUserRepository()->countCampaignsByUserId($id) > 0) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('admin.error_active_campaigns_delete'),
            ], 409);
            return;
        }

        try {
            $deleted = $this->getUserRepository()->deleteById($id);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23503') {
                $this->jsonResponse([
                    'ok' => false,
                    'error' => $this->t('admin.error_active_campaigns_delete'),
                ], 409);
                return;
            }

            throw $exception;
        }

        if (!$deleted) {
            $this->jsonResponse([
                'ok' => false,
                'error' => $this->t('admin.error_user_not_found'),
            ], 404);
            return;
        }

        error_log(sprintf(
            '[HexTavern][Admin] Admin #%d deleted user #%d (%s)',
            $currentUserId ?? 0,
            $existing->id(),
            $this->sanitizeForLog($existing->username()),
        ));

        $this->noContent();
    }

    /**
     * @return array{
     *     id: int,
     *     username: string,
     *     email: string,
     *     role: string,
     *     is_blocked: bool,
     *     campaign_count: int,
     *     created_at: string
     * }
     */
    private function serializeUser(User $user, int $campaignCount): array
    {
        return [
            'id' => $user->id(),
            'username' => $user->username(),
            'email' => $user->email(),
            'role' => $user->role(),
            'is_blocked' => $user->isBlocked(),
            'campaign_count' => $campaignCount,
            'created_at' => $this->getTranslator()->formatShortDate($user->createdAt()),
        ];
    }

    private function sanitizeForLog(string $value): string
    {
        return preg_replace('/[\r\n\t]+/', ' ', mb_substr($value, 0, 80)) ?? '';
    }
}
