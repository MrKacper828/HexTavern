<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Campaign;
use DateTimeImmutable;
use PDO;

final class CampaignRepository extends Repository
{
    /**
     * @return list<Campaign>
     */
    public function findAllWithDm(): array
    {
        $statement = $this->connection->prepare(
            'SELECT
                campaigns.id,
                campaigns.dm_id,
                campaigns.name,
                campaigns.description,
                campaigns.room_code,
                campaigns.is_locked,
                campaigns.last_played_at,
                campaigns.created_at,
                users.username AS dm_username,
                users.email AS dm_email
            FROM campaigns
            INNER JOIN users ON users.id = campaigns.dm_id
            ORDER BY campaigns.last_played_at DESC NULLS LAST, campaigns.id ASC',
        );
        $statement->execute();

        return array_map(
            fn (array $row): Campaign => $this->mapCampaign($row),
            $statement->fetchAll(),
        );
    }

    /**
     * @return list<Campaign>
     */
    public function findAllByDmId(int $dmId): array
    {
        $statement = $this->connection->prepare(
            'SELECT
                campaigns.id,
                campaigns.dm_id,
                campaigns.name,
                campaigns.description,
                campaigns.room_code,
                campaigns.is_locked,
                campaigns.last_played_at,
                campaigns.created_at,
                users.username AS dm_username,
                users.email AS dm_email
            FROM campaigns
            INNER JOIN users ON users.id = campaigns.dm_id
            WHERE campaigns.dm_id = :dm_id
            ORDER BY campaigns.last_played_at DESC NULLS LAST, campaigns.id ASC',
        );
        $statement->bindValue(':dm_id', $dmId, PDO::PARAM_INT);
        $statement->execute();

        return array_map(
            fn (array $row): Campaign => $this->mapCampaign($row),
            $statement->fetchAll(),
        );
    }

    public function findByIdWithDm(int $id): ?Campaign
    {
        $statement = $this->connection->prepare(
            'SELECT
                campaigns.id,
                campaigns.dm_id,
                campaigns.name,
                campaigns.description,
                campaigns.room_code,
                campaigns.is_locked,
                campaigns.last_played_at,
                campaigns.created_at,
                users.username AS dm_username,
                users.email AS dm_email
            FROM campaigns
            INNER JOIN users ON users.id = campaigns.dm_id
            WHERE campaigns.id = :id
            LIMIT 1',
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();

        return $row === false ? null : $this->mapCampaign($row);
    }

    public function findByRoomCode(string $roomCode): ?Campaign
    {
        $statement = $this->connection->prepare(
            'SELECT
                campaigns.id,
                campaigns.dm_id,
                campaigns.name,
                campaigns.description,
                campaigns.room_code,
                campaigns.is_locked,
                campaigns.last_played_at,
                campaigns.created_at,
                users.username AS dm_username,
                users.email AS dm_email
            FROM campaigns
            INNER JOIN users ON users.id = campaigns.dm_id
            WHERE UPPER(campaigns.room_code) = UPPER(:room_code)
            LIMIT 1',
        );
        $statement->bindValue(':room_code', trim($roomCode), PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();

        return $row === false ? null : $this->mapCampaign($row);
    }

    public function roomCodeExists(string $roomCode): bool
    {
        $statement = $this->connection->prepare(
            'SELECT 1
            FROM campaigns
            WHERE UPPER(room_code) = UPPER(:room_code)
            LIMIT 1',
        );
        $statement->bindValue(':room_code', trim($roomCode), PDO::PARAM_STR);
        $statement->execute();

        return $statement->fetchColumn() !== false;
    }

    public function create(int $dmId, string $name, string $description, string $roomCode): int
    {
        $statement = $this->connection->prepare(
            'INSERT INTO campaigns (dm_id, name, description, room_code)
            VALUES (:dm_id, :name, :description, :room_code)
            RETURNING id',
        );
        $statement->bindValue(':dm_id', $dmId, PDO::PARAM_INT);
        $statement->bindValue(':name', $name, PDO::PARAM_STR);
        $statement->bindValue(':description', $description, PDO::PARAM_STR);
        $statement->bindValue(':room_code', $roomCode, PDO::PARAM_STR);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function setLocked(int $campaignId, bool $isLocked): ?Campaign
    {
        $statement = $this->connection->prepare(
            'UPDATE campaigns
            SET is_locked = :is_locked
            FROM users
            WHERE campaigns.id = :id
              AND users.id = campaigns.dm_id
            RETURNING
                campaigns.id,
                campaigns.dm_id,
                campaigns.name,
                campaigns.description,
                campaigns.room_code,
                campaigns.is_locked,
                campaigns.last_played_at,
                campaigns.created_at,
                users.username AS dm_username,
                users.email AS dm_email',
        );
        $statement->bindValue(':is_locked', $isLocked, PDO::PARAM_BOOL);
        $statement->bindValue(':id', $campaignId, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();

        return $row === false ? null : $this->mapCampaign($row);
    }

    private function mapCampaign(array $row): Campaign
    {
        $rawLastPlayed = isset($row['last_played_at']) && trim((string) $row['last_played_at']) !== ''
            ? new DateTimeImmutable((string) $row['last_played_at'])
            : null;

        return new Campaign(
            id: (int) $row['id'],
            dmId: (int) $row['dm_id'],
            name: (string) $row['name'],
            description: (string) ($row['description'] ?? ''),
            roomCode: (string) $row['room_code'],
            lastPlayedAt: $rawLastPlayed,
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            dmUsername: isset($row['dm_username']) ? (string) $row['dm_username'] : null,
            dmEmail: isset($row['dm_email']) ? (string) $row['dm_email'] : null,
            isLocked: filter_var($row['is_locked'] ?? false, FILTER_VALIDATE_BOOLEAN),
        );
    }
}
