<?php

declare(strict_types=1);

namespace App\Model;

final class CharacterSpell
{
    public function __construct(
        private readonly int $id,
        private readonly int $characterId,
        private readonly string $name,
        private readonly string $tradition,
        private readonly string $spellType,
        private readonly int $spellRank,
        private readonly int $usesCurrent,
        private readonly int $usesMax,
        private readonly string $requirements,
        private readonly string $targetArea,
        private readonly string $duration,
        private readonly string $description,
        private readonly int $sortOrder,
    ) {
    }

    public function id(): int
    {
        return $this->id;
    }

    public function characterId(): int
    {
        return $this->characterId;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function tradition(): string
    {
        return $this->tradition;
    }

    public function spellType(): string
    {
        return $this->spellType;
    }

    public function spellRank(): int
    {
        return $this->spellRank;
    }

    public function usesCurrent(): int
    {
        return $this->usesCurrent;
    }

    public function usesMax(): int
    {
        return $this->usesMax;
    }

    public function requirements(): string
    {
        return $this->requirements;
    }

    public function targetArea(): string
    {
        return $this->targetArea;
    }

    public function duration(): string
    {
        return $this->duration;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function sortOrder(): int
    {
        return $this->sortOrder;
    }
}
