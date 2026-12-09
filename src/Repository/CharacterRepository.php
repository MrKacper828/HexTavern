<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Character;
use App\Model\CharacterFeature;
use App\Model\CharacterSpell;
use App\Model\CharacterWeapon;
use DateTimeImmutable;
use PDO;
use Throwable;

final class CharacterRepository extends Repository
{
    /**
     * @return list<Character>
     */
    public function findByCampaignId(int $campaignId): array
    {
        $statement = $this->connection->prepare(
            'SELECT *
            FROM characters
            WHERE campaign_id = :campaign_id
            ORDER BY id ASC',
        );
        $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->execute();

        return array_map(
            fn (array $row): Character => $this->mapCharacter($row),
            $statement->fetchAll(),
        );
    }

    public function findFullById(int $campaignId, int $characterId): ?Character
    {
        $statement = $this->connection->prepare(
            'SELECT *
            FROM characters
            WHERE id = :id AND campaign_id = :campaign_id',
        );
        $statement->bindValue(':id', $characterId, PDO::PARAM_INT);
        $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }

        $weapons = array_map(
            fn (array $weaponRow): CharacterWeapon => $this->mapWeapon($weaponRow),
            $this->findChildRows(
                'SELECT id, character_id, name, grip, damage, attack_bonus, properties, sort_order
                FROM character_weapons
                WHERE character_id = :character_id
                ORDER BY sort_order ASC, id ASC',
                $characterId,
            ),
        );

        $features = array_map(
            fn (array $featureRow): CharacterFeature => $this->mapFeature($featureRow),
            $this->findChildRows(
                'SELECT id, character_id, name, description, uses_current, uses_max, sort_order
                FROM character_features
                WHERE character_id = :character_id
                ORDER BY sort_order ASC, id ASC',
                $characterId,
            ),
        );

        $spells = array_map(
            fn (array $spellRow): CharacterSpell => $this->mapSpell($spellRow),
            $this->findChildRows(
                'SELECT
                    id,
                    character_id,
                    name,
                    tradition,
                    spell_type,
                    spell_rank,
                    uses_current,
                    uses_max,
                    requirements,
                    target_area,
                    duration,
                    description,
                    sort_order
                FROM character_spells
                WHERE character_id = :character_id
                ORDER BY sort_order ASC, id ASC',
                $characterId,
            ),
        );

        return $this->mapCharacter($row, $weapons, $features, $spells);
    }

    public function findByCampaignAndPlayerName(int $campaignId, string $playerName): ?Character
    {
        $normalizedName = trim($playerName);
        if ($normalizedName === '') {
            return null;
        }

        $statement = $this->connection->prepare(
            'SELECT *
            FROM characters
            WHERE campaign_id = :campaign_id
              AND (LOWER(COALESCE(player_name, \'\')) = LOWER(:player_name) OR LOWER(name) = LOWER(:character_name))
            ORDER BY CASE WHEN LOWER(COALESCE(player_name, \'\')) = LOWER(:priority_name) THEN 0 ELSE 1 END, id ASC
            LIMIT 1',
        );
        $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->bindValue(':player_name', $normalizedName, PDO::PARAM_STR);
        $statement->bindValue(':character_name', $normalizedName, PDO::PARAM_STR);
        $statement->bindValue(':priority_name', $normalizedName, PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();

        return $row === false ? null : $this->mapCharacter($row);
    }

    public function existsInCampaign(int $campaignId, int $characterId): bool
    {
        $statement = $this->connection->prepare(
            'SELECT 1
            FROM characters
            WHERE id = :id AND campaign_id = :campaign_id
            LIMIT 1',
        );
        $statement->bindValue(':id', $characterId, PDO::PARAM_INT);
        $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchColumn() !== false;
    }

    public function findOrCreateForPlayer(int $campaignId, string $playerName): int
    {
        $cleanName = trim($playerName);
        if ($cleanName === '') {
            $cleanName = 'Adventurer';
        }

        $cleanName = mb_substr($cleanName, 0, 80);
        $existing = $this->findByCampaignAndPlayerName($campaignId, $cleanName);

        if ($existing !== null) {
            return $existing->id();
        }

        return $this->create($campaignId, [
            'name' => $cleanName,
            'player_name' => $cleanName,
        ]);
    }

    public function create(int $campaignId, array $data = []): int
    {
        $merged = array_merge($this->defaultCharacterData(), $data);
        $weapons = is_array($data['weapons'] ?? null) ? $data['weapons'] : [];
        $features = is_array($data['features'] ?? null) ? $data['features'] : [];
        $spells = is_array($data['spells'] ?? null) ? $data['spells'] : [];

        $this->connection->beginTransaction();

        try {
            $statement = $this->connection->prepare(
                'INSERT INTO characters (
                    campaign_id,
                    player_name,
                    name,
                    avatar_path,
                    ancestry,
                    level,
                    size,
                    age,
                    gender,
                    build,
                    religion,
                    languages,
                    appearance,
                    personality,
                    background,
                    quirk,
                    professions,
                    racial_talents,
                    private_notes,
                    strength,
                    agility,
                    intellect,
                    will,
                    hp_current,
                    hp_max,
                    healing_rate,
                    defense,
                    speed,
                    perception,
                    power,
                    insanity,
                    corruption,
                    novice_path,
                    novice_training,
                    novice_talents,
                    expert_path,
                    expert_goal,
                    expert_story,
                    expert_talents,
                    master_path,
                    master_quest,
                    master_story,
                    master_talents,
                    armor_name,
                    armor_defense,
                    armor_properties,
                    shield_name,
                    shield_properties,
                    wealth_tier,
                    wealth_coins,
                    gear
                )
                VALUES (
                    :campaign_id,
                    :player_name,
                    :name,
                    :avatar_path,
                    :ancestry,
                    :level,
                    :size,
                    :age,
                    :gender,
                    :build,
                    :religion,
                    :languages,
                    :appearance,
                    :personality,
                    :background,
                    :quirk,
                    :professions,
                    :racial_talents,
                    :private_notes,
                    :strength,
                    :agility,
                    :intellect,
                    :will,
                    :hp_current,
                    :hp_max,
                    :healing_rate,
                    :defense,
                    :speed,
                    :perception,
                    :power,
                    :insanity,
                    :corruption,
                    :novice_path,
                    :novice_training,
                    :novice_talents,
                    :expert_path,
                    :expert_goal,
                    :expert_story,
                    :expert_talents,
                    :master_path,
                    :master_quest,
                    :master_story,
                    :master_talents,
                    :armor_name,
                    :armor_defense,
                    :armor_properties,
                    :shield_name,
                    :shield_properties,
                    :wealth_tier,
                    :wealth_coins,
                    :gear
                )
                RETURNING id',
            );

            $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
            $this->bindNullableString($statement, ':player_name', $merged['player_name']);
            $statement->bindValue(':name', (string) $merged['name'], PDO::PARAM_STR);
            $this->bindNullableString($statement, ':avatar_path', $merged['avatar_path']);
            $this->bindCharacterFields($statement, $merged);
            $statement->execute();

            $characterId = (int) $statement->fetchColumn();

            if ($weapons !== []) {
                $this->insertWeapons($characterId, $weapons);
            }
            if ($features !== []) {
                $this->insertFeatures($characterId, $features);
            }
            if ($spells !== []) {
                $this->insertSpells($characterId, $spells);
            }

            $this->connection->commit();

            return $characterId;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function updateFull(
        int $campaignId,
        int $characterId,
        array $data,
        array $weapons,
        array $features,
        array $spells,
    ): bool {
        $merged = array_merge($this->defaultCharacterData(), $data);

        $this->connection->beginTransaction();

        try {
            $statement = $this->connection->prepare(
                'UPDATE characters
                SET
                    player_name = :player_name,
                    name = :name,
                    ancestry = :ancestry,
                    level = :level,
                    size = :size,
                    age = :age,
                    gender = :gender,
                    build = :build,
                    religion = :religion,
                    languages = :languages,
                    appearance = :appearance,
                    personality = :personality,
                    background = :background,
                    quirk = :quirk,
                    professions = :professions,
                    racial_talents = :racial_talents,
                    private_notes = :private_notes,
                    strength = :strength,
                    agility = :agility,
                    intellect = :intellect,
                    will = :will,
                    hp_current = :hp_current,
                    hp_max = :hp_max,
                    healing_rate = :healing_rate,
                    defense = :defense,
                    speed = :speed,
                    perception = :perception,
                    power = :power,
                    insanity = :insanity,
                    corruption = :corruption,
                    novice_path = :novice_path,
                    novice_training = :novice_training,
                    novice_talents = :novice_talents,
                    expert_path = :expert_path,
                    expert_goal = :expert_goal,
                    expert_story = :expert_story,
                    expert_talents = :expert_talents,
                    master_path = :master_path,
                    master_quest = :master_quest,
                    master_story = :master_story,
                    master_talents = :master_talents,
                    armor_name = :armor_name,
                    armor_defense = :armor_defense,
                    armor_properties = :armor_properties,
                    shield_name = :shield_name,
                    shield_properties = :shield_properties,
                    wealth_tier = :wealth_tier,
                    wealth_coins = :wealth_coins,
                    gear = :gear,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id AND campaign_id = :campaign_id',
            );

            $statement->bindValue(':id', $characterId, PDO::PARAM_INT);
            $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
            $this->bindNullableString($statement, ':player_name', $merged['player_name']);
            $statement->bindValue(':name', (string) $merged['name'], PDO::PARAM_STR);
            $this->bindCharacterFields($statement, $merged);
            $statement->execute();

            if ($statement->rowCount() === 0) {
                $this->connection->rollBack();

                return false;
            }

            $this->deleteChildRows('character_weapons', $characterId);
            $this->deleteChildRows('character_features', $characterId);
            $this->deleteChildRows('character_spells', $characterId);

            $this->insertWeapons($characterId, $weapons);
            $this->insertFeatures($characterId, $features);
            $this->insertSpells($characterId, $spells);

            $this->connection->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function updateQuickStats(
        int $campaignId,
        int $characterId,
        array $stats,
        array $featureUses = [],
        array $spellUses = [],
    ): bool {
        $this->connection->beginTransaction();

        try {
            $statement = $this->connection->prepare(
                'UPDATE characters
                SET
                    hp_current = :hp_current,
                    hp_max = :hp_max,
                    defense = :defense,
                    speed = :speed,
                    healing_rate = :healing_rate,
                    insanity = :insanity,
                    corruption = :corruption,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id AND campaign_id = :campaign_id',
            );

            $hpMax = max(1, (int) ($stats['hp_max'] ?? 1));
            $hpCurrent = max(0, min($hpMax, (int) ($stats['hp_current'] ?? 0)));

            $statement->bindValue(':id', $characterId, PDO::PARAM_INT);
            $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
            $statement->bindValue(':hp_current', $hpCurrent, PDO::PARAM_INT);
            $statement->bindValue(':hp_max', $hpMax, PDO::PARAM_INT);
            $statement->bindValue(':defense', max(0, (int) ($stats['defense'] ?? 0)), PDO::PARAM_INT);
            $statement->bindValue(':speed', max(0, (int) ($stats['speed'] ?? 0)), PDO::PARAM_INT);
            $statement->bindValue(':healing_rate', max(0, (int) ($stats['healing_rate'] ?? 0)), PDO::PARAM_INT);
            $statement->bindValue(':insanity', max(0, (int) ($stats['insanity'] ?? 0)), PDO::PARAM_INT);
            $statement->bindValue(':corruption', max(0, (int) ($stats['corruption'] ?? 0)), PDO::PARAM_INT);
            $statement->execute();

            if ($statement->rowCount() === 0) {
                $this->connection->rollBack();

                return false;
            }

            if ($featureUses !== []) {
                $this->updateChildUses('character_features', $characterId, $featureUses);
            }

            if ($spellUses !== []) {
                $this->updateChildUses('character_spells', $characterId, $spellUses);
            }

            $this->connection->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function updateAvatarPath(int $campaignId, int $characterId, ?string $avatarPath): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE characters
            SET
                avatar_path = :avatar_path,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id AND campaign_id = :campaign_id',
        );
        $statement->bindValue(':id', $characterId, PDO::PARAM_INT);
        $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
        $this->bindNullableString($statement, ':avatar_path', $avatarPath);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    public function deleteById(int $campaignId, int $characterId): ?array
    {
        $statement = $this->connection->prepare(
            'DELETE FROM characters
            WHERE id = :id AND campaign_id = :campaign_id
            RETURNING id, avatar_path',
        );
        $statement->bindValue(':id', $characterId, PDO::PARAM_INT);
        $statement->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
        $statement->execute();

        $deleted = $statement->fetch();

        return $deleted === false ? null : $deleted;
    }

    private function findChildRows(string $sql, int $characterId): array
    {
        $statement = $this->connection->prepare($sql);
        $statement->bindValue(':character_id', $characterId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    private function deleteChildRows(string $table, int $characterId): void
    {
        $statement = $this->connection->prepare(
            sprintf('DELETE FROM %s WHERE character_id = :character_id', $table),
        );
        $statement->bindValue(':character_id', $characterId, PDO::PARAM_INT);
        $statement->execute();
    }

    private function updateChildUses(string $table, int $characterId, array $usesById): void
    {
        $statement = $this->connection->prepare(
            sprintf(
                'UPDATE %s
                SET uses_current = LEAST(uses_max, GREATEST(0, :uses_current))
                WHERE id = :id AND character_id = :character_id',
                $table,
            ),
        );

        foreach ($usesById as $itemId => $usesCurrent) {
            $numericId = (int) $itemId;
            if ($numericId <= 0) {
                continue;
            }

            $statement->bindValue(':uses_current', max(0, (int) $usesCurrent), PDO::PARAM_INT);
            $statement->bindValue(':id', $numericId, PDO::PARAM_INT);
            $statement->bindValue(':character_id', $characterId, PDO::PARAM_INT);
            $statement->execute();
        }
    }

    private function insertWeapons(int $characterId, array $weapons): void
    {
        if ($weapons === []) {
            return;
        }

        $statement = $this->connection->prepare(
            'INSERT INTO character_weapons (
                character_id,
                name,
                grip,
                damage,
                attack_bonus,
                properties,
                sort_order
            )
            VALUES (
                :character_id,
                :name,
                :grip,
                :damage,
                :attack_bonus,
                :properties,
                :sort_order
            )',
        );

        $order = 1;
        foreach ($weapons as $weapon) {
            if (!is_array($weapon)) {
                continue;
            }

            $name = trim((string) ($weapon['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $statement->bindValue(':character_id', $characterId, PDO::PARAM_INT);
            $statement->bindValue(':name', $name, PDO::PARAM_STR);
            $statement->bindValue(':grip', trim((string) ($weapon['grip'] ?? '')), PDO::PARAM_STR);
            $statement->bindValue(':damage', trim((string) ($weapon['damage'] ?? '')), PDO::PARAM_STR);
            $statement->bindValue(':attack_bonus', trim((string) ($weapon['attack_bonus'] ?? '')), PDO::PARAM_STR);
            $statement->bindValue(':properties', trim((string) ($weapon['properties'] ?? '')), PDO::PARAM_STR);
            $statement->bindValue(':sort_order', (int) ($weapon['sort_order'] ?? $order), PDO::PARAM_INT);
            $statement->execute();
            $order++;
        }
    }

    private function insertFeatures(int $characterId, array $features): void
    {
        if ($features === []) {
            return;
        }

        $statement = $this->connection->prepare(
            'INSERT INTO character_features (
                character_id,
                name,
                description,
                uses_current,
                uses_max,
                sort_order
            )
            VALUES (
                :character_id,
                :name,
                :description,
                :uses_current,
                :uses_max,
                :sort_order
            )',
        );

        $order = 1;
        foreach ($features as $feature) {
            if (!is_array($feature)) {
                continue;
            }

            $name = trim((string) ($feature['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $usesMax = max(0, (int) ($feature['uses_max'] ?? 0));
            $usesCurrent = max(0, min($usesMax, (int) ($feature['uses_current'] ?? 0)));

            $statement->bindValue(':character_id', $characterId, PDO::PARAM_INT);
            $statement->bindValue(':name', $name, PDO::PARAM_STR);
            $statement->bindValue(':description', trim((string) ($feature['description'] ?? '')), PDO::PARAM_STR);
            $statement->bindValue(':uses_current', $usesCurrent, PDO::PARAM_INT);
            $statement->bindValue(':uses_max', $usesMax, PDO::PARAM_INT);
            $statement->bindValue(':sort_order', (int) ($feature['sort_order'] ?? $order), PDO::PARAM_INT);
            $statement->execute();
            $order++;
        }
    }

    private function insertSpells(int $characterId, array $spells): void
    {
        if ($spells === []) {
            return;
        }

        $statement = $this->connection->prepare(
            'INSERT INTO character_spells (
                character_id,
                name,
                tradition,
                spell_type,
                spell_rank,
                uses_current,
                uses_max,
                requirements,
                target_area,
                duration,
                description,
                sort_order
            )
            VALUES (
                :character_id,
                :name,
                :tradition,
                :spell_type,
                :spell_rank,
                :uses_current,
                :uses_max,
                :requirements,
                :target_area,
                :duration,
                :description,
                :sort_order
            )',
        );

        $order = 1;
        foreach ($spells as $spell) {
            if (!is_array($spell)) {
                continue;
            }

            $name = trim((string) ($spell['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $spellRank = max(0, min(10, (int) ($spell['spell_rank'] ?? 0)));
            $usesMax = max(0, (int) ($spell['uses_max'] ?? 0));
            $usesCurrent = max(0, min($usesMax, (int) ($spell['uses_current'] ?? 0)));

            $statement->bindValue(':character_id', $characterId, PDO::PARAM_INT);
            $statement->bindValue(':name', $name, PDO::PARAM_STR);
            $statement->bindValue(':tradition', trim((string) ($spell['tradition'] ?? '')), PDO::PARAM_STR);
            $statement->bindValue(':spell_type', trim((string) ($spell['spell_type'] ?? '')), PDO::PARAM_STR);
            $statement->bindValue(':spell_rank', $spellRank, PDO::PARAM_INT);
            $statement->bindValue(':uses_current', $usesCurrent, PDO::PARAM_INT);
            $statement->bindValue(':uses_max', $usesMax, PDO::PARAM_INT);
            $statement->bindValue(':requirements', trim((string) ($spell['requirements'] ?? '')), PDO::PARAM_STR);
            $statement->bindValue(':target_area', trim((string) ($spell['target_area'] ?? '')), PDO::PARAM_STR);
            $statement->bindValue(':duration', trim((string) ($spell['duration'] ?? '')), PDO::PARAM_STR);
            $statement->bindValue(':description', trim((string) ($spell['description'] ?? '')), PDO::PARAM_STR);
            $statement->bindValue(':sort_order', (int) ($spell['sort_order'] ?? $order), PDO::PARAM_INT);
            $statement->execute();
            $order++;
        }
    }

    private function bindCharacterFields(\PDOStatement $statement, array $data): void
    {
        $stringFields = [
            'ancestry',
            'size',
            'age',
            'gender',
            'build',
            'religion',
            'languages',
            'appearance',
            'personality',
            'background',
            'quirk',
            'professions',
            'racial_talents',
            'private_notes',
            'novice_path',
            'novice_training',
            'novice_talents',
            'expert_path',
            'expert_goal',
            'expert_story',
            'expert_talents',
            'master_path',
            'master_quest',
            'master_story',
            'master_talents',
            'armor_name',
            'armor_defense',
            'armor_properties',
            'shield_name',
            'shield_properties',
            'wealth_tier',
            'wealth_coins',
            'gear',
        ];

        foreach ($stringFields as $field) {
            $statement->bindValue(':' . $field, (string) $data[$field], PDO::PARAM_STR);
        }

        $intFields = [
            'level',
            'strength',
            'agility',
            'intellect',
            'will',
            'hp_current',
            'hp_max',
            'healing_rate',
            'defense',
            'speed',
            'perception',
            'power',
            'insanity',
            'corruption',
        ];

        foreach ($intFields as $field) {
            $statement->bindValue(':' . $field, (int) $data[$field], PDO::PARAM_INT);
        }
    }

    private function bindNullableString(\PDOStatement $statement, string $parameter, mixed $value): void
    {
        if ($value === null || trim((string) $value) === '') {
            $statement->bindValue($parameter, null, PDO::PARAM_NULL);

            return;
        }

        $statement->bindValue($parameter, trim((string) $value), PDO::PARAM_STR);
    }

    private function defaultCharacterData(): array
    {
        return [
            'player_name' => null,
            'name' => 'Unnamed Adventurer',
            'avatar_path' => null,
            'ancestry' => 'Human',
            'level' => 1,
            'size' => '1',
            'age' => '',
            'gender' => '',
            'build' => '',
            'religion' => '',
            'languages' => 'Common',
            'appearance' => '',
            'personality' => '',
            'background' => '',
            'quirk' => '',
            'professions' => '',
            'racial_talents' => '',
            'private_notes' => '',
            'strength' => 10,
            'agility' => 10,
            'intellect' => 10,
            'will' => 10,
            'hp_current' => 10,
            'hp_max' => 10,
            'healing_rate' => 2,
            'defense' => 10,
            'speed' => 10,
            'perception' => 10,
            'power' => 0,
            'insanity' => 0,
            'corruption' => 0,
            'novice_path' => '',
            'novice_training' => '',
            'novice_talents' => '',
            'expert_path' => '',
            'expert_goal' => '',
            'expert_story' => '',
            'expert_talents' => '',
            'master_path' => '',
            'master_quest' => '',
            'master_story' => '',
            'master_talents' => '',
            'armor_name' => '',
            'armor_defense' => '',
            'armor_properties' => '',
            'shield_name' => '',
            'shield_properties' => '',
            'wealth_tier' => '',
            'wealth_coins' => '',
            'gear' => '',
        ];
    }

    /**
     * @param list<CharacterWeapon> $weapons
     * @param list<CharacterFeature> $features
     * @param list<CharacterSpell> $spells
     */
    private function mapCharacter(
        array $row,
        array $weapons = [],
        array $features = [],
        array $spells = [],
    ): Character {
        $playerName = isset($row['player_name']) && trim((string) $row['player_name']) !== ''
            ? (string) $row['player_name']
            : null;
        $avatarPath = isset($row['avatar_path']) && trim((string) $row['avatar_path']) !== ''
            ? (string) $row['avatar_path']
            : null;
        $createdAt = isset($row['created_at']) && trim((string) $row['created_at']) !== ''
            ? new DateTimeImmutable((string) $row['created_at'])
            : null;
        $updatedAt = isset($row['updated_at']) && trim((string) $row['updated_at']) !== ''
            ? new DateTimeImmutable((string) $row['updated_at'])
            : null;

        return new Character(
            id: (int) $row['id'],
            campaignId: (int) $row['campaign_id'],
            playerName: $playerName,
            name: (string) $row['name'],
            avatarPath: $avatarPath,
            ancestry: (string) ($row['ancestry'] ?? ''),
            level: (int) ($row['level'] ?? 1),
            size: (string) ($row['size'] ?? '1'),
            age: (string) ($row['age'] ?? ''),
            gender: (string) ($row['gender'] ?? ''),
            build: (string) ($row['build'] ?? ''),
            religion: (string) ($row['religion'] ?? ''),
            languages: (string) ($row['languages'] ?? ''),
            appearance: (string) ($row['appearance'] ?? ''),
            personality: (string) ($row['personality'] ?? ''),
            background: (string) ($row['background'] ?? ''),
            quirk: (string) ($row['quirk'] ?? ''),
            professions: (string) ($row['professions'] ?? ''),
            racialTalents: (string) ($row['racial_talents'] ?? ''),
            privateNotes: (string) ($row['private_notes'] ?? ''),
            strength: (int) ($row['strength'] ?? 10),
            agility: (int) ($row['agility'] ?? 10),
            intellect: (int) ($row['intellect'] ?? 10),
            will: (int) ($row['will'] ?? 10),
            hpCurrent: (int) ($row['hp_current'] ?? 0),
            hpMax: (int) ($row['hp_max'] ?? 10),
            healingRate: (int) ($row['healing_rate'] ?? 2),
            defense: (int) ($row['defense'] ?? 10),
            speed: (int) ($row['speed'] ?? 10),
            perception: (int) ($row['perception'] ?? 10),
            power: (int) ($row['power'] ?? 0),
            insanity: (int) ($row['insanity'] ?? 0),
            corruption: (int) ($row['corruption'] ?? 0),
            novicePath: (string) ($row['novice_path'] ?? ''),
            noviceTraining: (string) ($row['novice_training'] ?? ''),
            noviceTalents: (string) ($row['novice_talents'] ?? ''),
            expertPath: (string) ($row['expert_path'] ?? ''),
            expertGoal: (string) ($row['expert_goal'] ?? ''),
            expertStory: (string) ($row['expert_story'] ?? ''),
            expertTalents: (string) ($row['expert_talents'] ?? ''),
            masterPath: (string) ($row['master_path'] ?? ''),
            masterQuest: (string) ($row['master_quest'] ?? ''),
            masterStory: (string) ($row['master_story'] ?? ''),
            masterTalents: (string) ($row['master_talents'] ?? ''),
            armorName: (string) ($row['armor_name'] ?? ''),
            armorDefense: (string) ($row['armor_defense'] ?? ''),
            armorProperties: (string) ($row['armor_properties'] ?? ''),
            shieldName: (string) ($row['shield_name'] ?? ''),
            shieldProperties: (string) ($row['shield_properties'] ?? ''),
            wealthTier: (string) ($row['wealth_tier'] ?? ''),
            wealthCoins: (string) ($row['wealth_coins'] ?? ''),
            gear: (string) ($row['gear'] ?? ''),
            createdAt: $createdAt,
            updatedAt: $updatedAt,
            weapons: $weapons,
            features: $features,
            spells: $spells,
        );
    }

    private function mapWeapon(array $row): CharacterWeapon
    {
        return new CharacterWeapon(
            id: (int) $row['id'],
            characterId: (int) $row['character_id'],
            name: (string) ($row['name'] ?? ''),
            grip: (string) ($row['grip'] ?? ''),
            damage: (string) ($row['damage'] ?? ''),
            attackBonus: (string) ($row['attack_bonus'] ?? ''),
            properties: (string) ($row['properties'] ?? ''),
            sortOrder: (int) ($row['sort_order'] ?? 0),
        );
    }

    private function mapFeature(array $row): CharacterFeature
    {
        return new CharacterFeature(
            id: (int) $row['id'],
            characterId: (int) $row['character_id'],
            name: (string) ($row['name'] ?? ''),
            description: (string) ($row['description'] ?? ''),
            usesCurrent: (int) ($row['uses_current'] ?? 0),
            usesMax: (int) ($row['uses_max'] ?? 0),
            sortOrder: (int) ($row['sort_order'] ?? 0),
        );
    }

    private function mapSpell(array $row): CharacterSpell
    {
        return new CharacterSpell(
            id: (int) $row['id'],
            characterId: (int) $row['character_id'],
            name: (string) ($row['name'] ?? ''),
            tradition: (string) ($row['tradition'] ?? ''),
            spellType: (string) ($row['spell_type'] ?? ''),
            spellRank: (int) ($row['spell_rank'] ?? 0),
            usesCurrent: (int) ($row['uses_current'] ?? 0),
            usesMax: (int) ($row['uses_max'] ?? 0),
            requirements: (string) ($row['requirements'] ?? ''),
            targetArea: (string) ($row['target_area'] ?? ''),
            duration: (string) ($row['duration'] ?? ''),
            description: (string) ($row['description'] ?? ''),
            sortOrder: (int) ($row['sort_order'] ?? 0),
        );
    }
}
