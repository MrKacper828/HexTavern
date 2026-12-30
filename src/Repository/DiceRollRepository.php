<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\DiceRoll;
use DateTimeImmutable;
use JsonException;
use PDO;

final class DiceRollRepository extends Repository
{
    /**
     * @return list<DiceRoll>
     */
    public function findRecentByCampaignId(int $campaignId, int $limit = 50): array
    {
        $clampedLimit = max(1, min(100, $limit));

        $statement = $this->connection->prepare(
            'SELECT id, campaign_id, roller_name, formula, groups_json, modifier, total, created_at
            FROM dice_rolls
            WHERE campaign_id = :campaign_id
            ORDER BY created_at DESC, id DESC
            LIMIT :limit',
        );
        $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->bindValue(':limit', $clampedLimit, PDO::PARAM_INT);
        $statement->execute();

        return array_map(
            fn (array $row): DiceRoll => $this->mapDiceRoll($row),
            $statement->fetchAll(),
        );
    }

    /**
     * @param list<array{type: string, sides: int, values: list<int>, sum: int, summary: string}> $groups
     */
    public function create(
        int $campaignId,
        string $rollerName,
        string $formula,
        array $groups,
        int $modifier,
        int $total,
    ): DiceRoll {
        $groupsJson = json_encode($groups, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $statement = $this->connection->prepare(
            'INSERT INTO dice_rolls (campaign_id, roller_name, formula, groups_json, modifier, total)
            VALUES (:campaign_id, :roller_name, :formula, CAST(:groups_json AS jsonb), :modifier, :total)
            RETURNING id, campaign_id, roller_name, formula, groups_json, modifier, total, created_at',
        );
        $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->bindValue(':roller_name', $rollerName, PDO::PARAM_STR);
        $statement->bindValue(':formula', $formula, PDO::PARAM_STR);
        $statement->bindValue(':groups_json', $groupsJson, PDO::PARAM_STR);
        $statement->bindValue(':modifier', $modifier, PDO::PARAM_INT);
        $statement->bindValue(':total', $total, PDO::PARAM_INT);
        $statement->execute();

        /** @var array<string, mixed> $row */
        $row = $statement->fetch();

        return $this->mapDiceRoll($row);
    }

    public function deleteByCampaignId(int $campaignId): int
    {
        $statement = $this->connection->prepare(
            'DELETE FROM dice_rolls
            WHERE campaign_id = :campaign_id',
        );
        $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount();
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapDiceRoll(array $row): DiceRoll
    {
        $rawGroups = [];
        $encoded = (string) ($row['groups_json'] ?? '[]');

        try {
            $decoded = json_decode($encoded, true, 16, JSON_THROW_ON_ERROR);
            if (is_array($decoded)) {
                $rawGroups = $decoded;
            }
        } catch (JsonException) {
            $rawGroups = [];
        }

        $groups = [];
        foreach ($rawGroups as $group) {
            if (!is_array($group)) {
                continue;
            }

            $sides = (int) ($group['sides'] ?? 0);
            $rawValues = is_array($group['values'] ?? null) ? $group['values'] : [];
            $values = array_values(array_map(static fn (mixed $value): int => (int) $value, $rawValues));
            $sum = isset($group['sum']) ? (int) $group['sum'] : array_sum($values);
            $type = isset($group['type']) && trim((string) $group['type']) !== ''
                ? trim((string) $group['type'])
                : ($sides > 0 ? 'D' . $sides : 'DIE');
            $summary = isset($group['summary']) && trim((string) $group['summary']) !== ''
                ? trim((string) $group['summary'])
                : sprintf('%dd%d: %d', count($values), $sides, $sum);

            $groups[] = [
                'type' => $type,
                'sides' => $sides,
                'values' => $values,
                'sum' => $sum,
                'summary' => $summary,
            ];
        }

        return new DiceRoll(
            id: (int) $row['id'],
            campaignId: (int) $row['campaign_id'],
            rollerName: (string) $row['roller_name'],
            formula: (string) $row['formula'],
            groups: $groups,
            modifier: (int) $row['modifier'],
            total: (int) $row['total'],
            createdAt: new DateTimeImmutable((string) $row['created_at']),
        );
    }
}
