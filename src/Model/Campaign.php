<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final class Campaign
{
    public function __construct(
        private readonly int $id,
        private readonly int $dmId,
        private readonly string $name,
        private readonly string $description,
        private readonly string $roomCode,
        private readonly ?DateTimeImmutable $lastPlayedAt,
        private readonly DateTimeImmutable $createdAt,
        private readonly ?string $dmUsername = null,
        private readonly ?string $dmEmail = null,
        private readonly bool $isLocked = false,
    ) {
    }

    public function id(): int
    {
        return $this->id;
    }

    public function dmId(): int
    {
        return $this->dmId;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function roomCode(): string
    {
        return $this->roomCode;
    }

    public function lastPlayedAt(): ?DateTimeImmutable
    {
        return $this->lastPlayedAt;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function dmUsername(): ?string
    {
        return $this->dmUsername;
    }

    public function dmEmail(): ?string
    {
        return $this->dmEmail;
    }

    public function isLocked(): bool
    {
        return $this->isLocked;
    }

    public function isOwnedBy(int $userId): bool
    {
        return $this->dmId === $userId;
    }

    public function dmDisplayName(): string
    {
        $username = trim((string) ($this->dmUsername ?? ''));
        if ($username !== '') {
            return $username;
        }

        return trim((string) ($this->dmEmail ?? ''));
    }
}
