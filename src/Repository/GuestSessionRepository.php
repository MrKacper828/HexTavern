<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\GuestSession;
use DateTimeImmutable;
use PDO;

final class GuestSessionRepository extends Repository
{
    public function create(
        int $campaignId,
        ?int $characterId,
        string $sessionTokenHash,
        string $guestName,
    ): GuestSession {
        $statement = $this->connection->prepare(
            'INSERT INTO guest_sessions (campaign_id, character_id, session_token_hash, guest_name)
            VALUES (:campaign_id, :character_id, :token_hash, :guest_name)
            RETURNING id, campaign_id, character_id, guest_name, joined_at, last_seen_at, kicked_at, left_at',
        );
        $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
        if ($characterId !== null && $characterId > 0) {
            $statement->bindValue(':character_id', $characterId, PDO::PARAM_INT);
        } else {
            $statement->bindValue(':character_id', null, PDO::PARAM_NULL);
        }
        $statement->bindValue(':token_hash', $sessionTokenHash, PDO::PARAM_STR);
        $statement->bindValue(':guest_name', mb_substr(trim($guestName), 0, 50), PDO::PARAM_STR);
        $statement->execute();

        /** @var array<string, mixed> $row */
        $row = $statement->fetch();

        return $this->mapGuestSession($row);
    }

    public function findByTokenHash(string $sessionTokenHash): ?GuestSession
    {
        $statement = $this->connection->prepare(
            'SELECT
                gs.id,
                gs.campaign_id,
                gs.character_id,
                gs.guest_name,
                gs.joined_at,
                gs.last_seen_at,
                gs.kicked_at,
                gs.left_at,
                c.name AS character_name
            FROM guest_sessions gs
            LEFT JOIN characters c ON c.id = gs.character_id
            WHERE gs.session_token_hash = :token_hash
            LIMIT 1',
        );
        $statement->bindValue(':token_hash', $sessionTokenHash, PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();

        return $row === false ? null : $this->mapGuestSession($row);
    }

    /**
     * @return list<GuestSession>
     */
    public function findActiveByCampaignId(
        int $campaignId,
        int $activeWindowSeconds = GuestSession::ACTIVE_WINDOW_SECONDS,
    ): array {
        $statement = $this->connection->prepare(
            'SELECT
                gs.id,
                gs.campaign_id,
                gs.character_id,
                gs.guest_name,
                gs.joined_at,
                gs.last_seen_at,
                gs.kicked_at,
                gs.left_at,
                c.name AS character_name
            FROM guest_sessions gs
            LEFT JOIN characters c ON c.id = gs.character_id
            WHERE gs.campaign_id = :campaign_id
              AND gs.kicked_at IS NULL
              AND gs.left_at IS NULL
              AND gs.last_seen_at >= (CURRENT_TIMESTAMP - (:active_window_seconds * INTERVAL \'1 second\'))
            ORDER BY gs.last_seen_at DESC, gs.id DESC',
        );
        $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->bindValue(':active_window_seconds', max(1, $activeWindowSeconds), PDO::PARAM_INT);
        $statement->execute();

        return array_map(
            fn (array $row): GuestSession => $this->mapGuestSession($row),
            $statement->fetchAll(),
        );
    }

    public function touchLastSeen(int $guestSessionId): void
    {
        $statement = $this->connection->prepare(
            'UPDATE guest_sessions
            SET last_seen_at = CURRENT_TIMESTAMP
            WHERE id = :id
              AND kicked_at IS NULL
              AND left_at IS NULL',
        );
        $statement->bindValue(':id', $guestSessionId, PDO::PARAM_INT);
        $statement->execute();
    }

    public function updateCharacterId(int $guestSessionId, int $characterId): void
    {
        $statement = $this->connection->prepare(
            'UPDATE guest_sessions
            SET character_id = :character_id
            WHERE id = :id
              AND kicked_at IS NULL
              AND left_at IS NULL',
        );
        $statement->bindValue(':character_id', $characterId, PDO::PARAM_INT);
        $statement->bindValue(':id', $guestSessionId, PDO::PARAM_INT);
        $statement->execute();
    }

    public function markKicked(int $campaignId, int $guestSessionId): ?GuestSession
    {
        $statement = $this->connection->prepare(
            'UPDATE guest_sessions
            SET kicked_at = CURRENT_TIMESTAMP
            WHERE id = :id
              AND campaign_id = :campaign_id
              AND kicked_at IS NULL
              AND left_at IS NULL
            RETURNING id, campaign_id, character_id, guest_name, joined_at, last_seen_at, kicked_at, left_at',
        );
        $statement->bindValue(':id', $guestSessionId, PDO::PARAM_INT);
        $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();

        return $row === false ? null : $this->mapGuestSession($row);
    }

    public function markLeftByTokenHash(string $sessionTokenHash): void
    {
        $statement = $this->connection->prepare(
            'UPDATE guest_sessions
            SET left_at = CURRENT_TIMESTAMP
            WHERE session_token_hash = :token_hash
              AND left_at IS NULL
              AND kicked_at IS NULL',
        );
        $statement->bindValue(':token_hash', $sessionTokenHash, PDO::PARAM_STR);
        $statement->execute();
    }

    public function deleteExpired(int $revokedRetentionHours = 24, int $inactiveRetentionDays = 7): int
    {
        $statement = $this->connection->prepare(
            'DELETE FROM guest_sessions
            WHERE (
                kicked_at IS NOT NULL
                AND kicked_at < (CURRENT_TIMESTAMP - (:revoked_hours_kicked * INTERVAL \'1 hour\'))
            )
            OR (
                left_at IS NOT NULL
                AND left_at < (CURRENT_TIMESTAMP - (:revoked_hours_left * INTERVAL \'1 hour\'))
            )
            OR (
                last_seen_at < (CURRENT_TIMESTAMP - (:inactive_days * INTERVAL \'1 day\'))
            )',
        );
        $statement->bindValue(':revoked_hours_kicked', max(1, $revokedRetentionHours), PDO::PARAM_INT);
        $statement->bindValue(':revoked_hours_left', max(1, $revokedRetentionHours), PDO::PARAM_INT);
        $statement->bindValue(':inactive_days', max(1, $inactiveRetentionDays), PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount();
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapGuestSession(array $row): GuestSession
    {
        $rawCharacterId = $row['character_id'] ?? null;
        $rawKickedAt = isset($row['kicked_at']) && trim((string) $row['kicked_at']) !== ''
            ? new DateTimeImmutable((string) $row['kicked_at'])
            : null;
        $rawLeftAt = isset($row['left_at']) && trim((string) $row['left_at']) !== ''
            ? new DateTimeImmutable((string) $row['left_at'])
            : null;
        $rawCharacterName = isset($row['character_name']) && trim((string) $row['character_name']) !== ''
            ? (string) $row['character_name']
            : null;

        return new GuestSession(
            id: (int) $row['id'],
            campaignId: (int) $row['campaign_id'],
            characterId: is_numeric($rawCharacterId) && (int) $rawCharacterId > 0 ? (int) $rawCharacterId : null,
            guestName: (string) $row['guest_name'],
            joinedAt: new DateTimeImmutable((string) $row['joined_at']),
            lastSeenAt: new DateTimeImmutable((string) $row['last_seen_at']),
            kickedAt: $rawKickedAt,
            leftAt: $rawLeftAt,
            characterName: $rawCharacterName,
        );
    }
}
