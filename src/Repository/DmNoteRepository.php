<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\DmNote;
use DateTimeImmutable;
use PDO;

final class DmNoteRepository extends Repository
{
    /**
     * @return array<string, DmNote>
     */
    public function findByCampaignId(int $campaignId): array
    {
        $statement = $this->connection->prepare(
            'SELECT id, campaign_id, tab_key, content, updated_at
            FROM dm_notes
            WHERE campaign_id = :campaign_id
            ORDER BY tab_key ASC',
        );
        $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->execute();

        $notes = [];
        foreach ($statement->fetchAll() as $row) {
            $note = $this->mapDmNote($row);
            $notes[$note->tabKey()] = $note;
        }

        return $notes;
    }

    /**
     * @return array<string, string>
     */
    public function findContentMapByCampaignId(int $campaignId): array
    {
        $contentMap = [];
        foreach (DmNote::ALLOWED_TABS as $tabKey) {
            $contentMap[$tabKey] = '';
        }

        foreach ($this->findByCampaignId($campaignId) as $tabKey => $note) {
            if (array_key_exists($tabKey, $contentMap)) {
                $contentMap[$tabKey] = $note->content();
            }
        }

        return $contentMap;
    }

    public function upsert(int $campaignId, string $tabKey, string $content): DmNote
    {
        $statement = $this->connection->prepare(
            'INSERT INTO dm_notes (campaign_id, tab_key, content, updated_at)
            VALUES (:campaign_id, :tab_key, :content, CURRENT_TIMESTAMP)
            ON CONFLICT (campaign_id, tab_key) DO UPDATE SET
                content = EXCLUDED.content,
                updated_at = CURRENT_TIMESTAMP
            RETURNING id, campaign_id, tab_key, content, updated_at',
        );
        $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->bindValue(':tab_key', $tabKey, PDO::PARAM_STR);
        $statement->bindValue(':content', $content, PDO::PARAM_STR);
        $statement->execute();

        /** @var array<string, mixed> $row */
        $row = $statement->fetch();

        return $this->mapDmNote($row);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapDmNote(array $row): DmNote
    {
        return new DmNote(
            id: (int) $row['id'],
            campaignId: (int) $row['campaign_id'],
            tabKey: (string) $row['tab_key'],
            content: (string) ($row['content'] ?? ''),
            updatedAt: new DateTimeImmutable((string) $row['updated_at']),
        );
    }
}
