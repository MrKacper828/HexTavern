<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final class PasswordResetToken
{
    public function __construct(
        private readonly int $id,
        private readonly int $userId,
        private readonly string $codeHash,
        private readonly int $attempts,
        private readonly DateTimeImmutable $expiresAt,
        private readonly ?DateTimeImmutable $usedAt,
        private readonly DateTimeImmutable $createdAt,
    ) {
    }

    public function id(): int
    {
        return $this->id;
    }

    public function userId(): int
    {
        return $this->userId;
    }

    public function codeHash(): string
    {
        return $this->codeHash;
    }

    public function attempts(): int
    {
        return $this->attempts;
    }

    public function expiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function usedAt(): ?DateTimeImmutable
    {
        return $this->usedAt;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function isUsed(): bool
    {
        return $this->usedAt !== null;
    }
}
