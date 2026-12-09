<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final class Character
{
    /**
     * @param list<CharacterWeapon> $weapons
     * @param list<CharacterFeature> $features
     * @param list<CharacterSpell> $spells
     */
    public function __construct(
        private readonly int $id,
        private readonly int $campaignId,
        private readonly ?string $playerName,
        private readonly string $name,
        private readonly ?string $avatarPath,
        private readonly string $ancestry,
        private readonly int $level,
        private readonly string $size,
        private readonly string $age,
        private readonly string $gender,
        private readonly string $build,
        private readonly string $religion,
        private readonly string $languages,
        private readonly string $appearance,
        private readonly string $personality,
        private readonly string $background,
        private readonly string $quirk,
        private readonly string $professions,
        private readonly string $racialTalents,
        private readonly string $privateNotes,
        private readonly int $strength,
        private readonly int $agility,
        private readonly int $intellect,
        private readonly int $will,
        private readonly int $hpCurrent,
        private readonly int $hpMax,
        private readonly int $healingRate,
        private readonly int $defense,
        private readonly int $speed,
        private readonly int $perception,
        private readonly int $power,
        private readonly int $insanity,
        private readonly int $corruption,
        private readonly string $novicePath,
        private readonly string $noviceTraining,
        private readonly string $noviceTalents,
        private readonly string $expertPath,
        private readonly string $expertGoal,
        private readonly string $expertStory,
        private readonly string $expertTalents,
        private readonly string $masterPath,
        private readonly string $masterQuest,
        private readonly string $masterStory,
        private readonly string $masterTalents,
        private readonly string $armorName,
        private readonly string $armorDefense,
        private readonly string $armorProperties,
        private readonly string $shieldName,
        private readonly string $shieldProperties,
        private readonly string $wealthTier,
        private readonly string $wealthCoins,
        private readonly string $gear,
        private readonly ?DateTimeImmutable $createdAt = null,
        private readonly ?DateTimeImmutable $updatedAt = null,
        private readonly array $weapons = [],
        private readonly array $features = [],
        private readonly array $spells = [],
    ) {
    }

    public function id(): int
    {
        return $this->id;
    }

    public function campaignId(): int
    {
        return $this->campaignId;
    }

    public function playerName(): ?string
    {
        return $this->playerName;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function avatarPath(): ?string
    {
        return $this->avatarPath;
    }

    public function ancestry(): string
    {
        return $this->ancestry;
    }

    public function level(): int
    {
        return $this->level;
    }

    public function size(): string
    {
        return $this->size;
    }

    public function age(): string
    {
        return $this->age;
    }

    public function gender(): string
    {
        return $this->gender;
    }

    public function build(): string
    {
        return $this->build;
    }

    public function religion(): string
    {
        return $this->religion;
    }

    public function languages(): string
    {
        return $this->languages;
    }

    public function appearance(): string
    {
        return $this->appearance;
    }

    public function personality(): string
    {
        return $this->personality;
    }

    public function background(): string
    {
        return $this->background;
    }

    public function quirk(): string
    {
        return $this->quirk;
    }

    public function professions(): string
    {
        return $this->professions;
    }

    public function racialTalents(): string
    {
        return $this->racialTalents;
    }

    public function privateNotes(): string
    {
        return $this->privateNotes;
    }

    public function strength(): int
    {
        return $this->strength;
    }

    public function agility(): int
    {
        return $this->agility;
    }

    public function intellect(): int
    {
        return $this->intellect;
    }

    public function will(): int
    {
        return $this->will;
    }

    public function hpCurrent(): int
    {
        return $this->hpCurrent;
    }

    public function hpMax(): int
    {
        return $this->hpMax;
    }

    public function healingRate(): int
    {
        return $this->healingRate;
    }

    public function defense(): int
    {
        return $this->defense;
    }

    public function speed(): int
    {
        return $this->speed;
    }

    public function perception(): int
    {
        return $this->perception;
    }

    public function power(): int
    {
        return $this->power;
    }

    public function insanity(): int
    {
        return $this->insanity;
    }

    public function corruption(): int
    {
        return $this->corruption;
    }

    public function novicePath(): string
    {
        return $this->novicePath;
    }

    public function noviceTraining(): string
    {
        return $this->noviceTraining;
    }

    public function noviceTalents(): string
    {
        return $this->noviceTalents;
    }

    public function expertPath(): string
    {
        return $this->expertPath;
    }

    public function expertGoal(): string
    {
        return $this->expertGoal;
    }

    public function expertStory(): string
    {
        return $this->expertStory;
    }

    public function expertTalents(): string
    {
        return $this->expertTalents;
    }

    public function masterPath(): string
    {
        return $this->masterPath;
    }

    public function masterQuest(): string
    {
        return $this->masterQuest;
    }

    public function masterStory(): string
    {
        return $this->masterStory;
    }

    public function masterTalents(): string
    {
        return $this->masterTalents;
    }

    public function armorName(): string
    {
        return $this->armorName;
    }

    public function armorDefense(): string
    {
        return $this->armorDefense;
    }

    public function armorProperties(): string
    {
        return $this->armorProperties;
    }

    public function shieldName(): string
    {
        return $this->shieldName;
    }

    public function shieldProperties(): string
    {
        return $this->shieldProperties;
    }

    public function wealthTier(): string
    {
        return $this->wealthTier;
    }

    public function wealthCoins(): string
    {
        return $this->wealthCoins;
    }

    public function gear(): string
    {
        return $this->gear;
    }

    public function createdAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function updatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @return list<CharacterWeapon>
     */
    public function weapons(): array
    {
        return $this->weapons;
    }

    /**
     * @return list<CharacterFeature>
     */
    public function features(): array
    {
        return $this->features;
    }

    /**
     * @return list<CharacterSpell>
     */
    public function spells(): array
    {
        return $this->spells;
    }

    public function primaryPath(): string
    {
        $master = trim($this->masterPath);
        if ($master !== '') {
            return $master;
        }

        $expert = trim($this->expertPath);
        if ($expert !== '') {
            return $expert;
        }

        return trim($this->novicePath);
    }

    public function attributeModifierValue(int $score): int
    {
        return $score - 10;
    }

    public function belongsToCampaign(int $campaignId): bool
    {
        return $this->campaignId === $campaignId;
    }
}
