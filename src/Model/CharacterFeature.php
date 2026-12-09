<?php

declare(strict_types=1);

namespace App\Model;

final class CharacterFeature
{
    public function __construct(
        private readonly int $id,
        private readonly int $characterId,
        private readonly string $name,
        private readonly string $description,
        private readonly int $usesCurrent,
        private readonly int $usesMax,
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

    public function description(): string
    {
        return $this->description;
    }

    public function usesCurrent(): int
    {
        return $this->usesCurrent;
    }

    public function usesMax(): int
    {
        return $this->usesMax;
    }

    public function sortOrder(): int
    {
        return $this->sortOrder;
    }
}
