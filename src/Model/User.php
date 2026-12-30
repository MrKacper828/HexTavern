<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final class User
{
    public function __construct(
        private readonly int $id,
        private readonly string $username,
        private readonly string $email,
        private readonly string $passwordHash,
        private readonly string $role,
        private readonly DateTimeImmutable $createdAt,
        private readonly bool $isBlocked = false,
    ) {
    }

    public function id(): int
    {
        return $this->id;
    }

    public function username(): string
    {
        return $this->username;
    }

    public function email(): string
    {
        return $this->email;
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    public function role(): string
    {
        return $this->role;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isDm(): bool
    {
        return $this->role === 'dm';
    }

    public function isBlocked(): bool
    {
        return $this->isBlocked;
    }
}
