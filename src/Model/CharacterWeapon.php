<?php

declare(strict_types=1);

namespace App\Model;

final class CharacterWeapon
{
    public function __construct(
        private readonly int $id,
        private readonly int $characterId,
        private readonly string $name,
        private readonly string $grip,
        private readonly string $damage,
        private readonly string $attackBonus,
        private readonly string $properties,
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

    public function grip(): string
    {
        return $this->grip;
    }

    public function damage(): string
    {
        return $this->damage;
    }

    public function attackBonus(): string
    {
        return $this->attackBonus;
    }

    public function properties(): string
    {
        return $this->properties;
    }

    public function sortOrder(): int
    {
        return $this->sortOrder;
    }
}
