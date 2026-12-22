<?php

declare(strict_types=1);

namespace App\Service;

use Closure;
use DateTimeImmutable;
use DateTimeZone;

final class VerificationCodeService
{
    public const DEFAULT_TTL_SECONDS = 900;
    public const DEFAULT_MAX_ATTEMPTS = 5;
    public const DEFAULT_RESEND_COOLDOWN_SECONDS = 60;

    private int $ttlSeconds;
    private int $maxAttempts;
    private int $resendCooldownSeconds;
    private Closure $clock;

    public function __construct(
        int $ttlSeconds = self::DEFAULT_TTL_SECONDS,
        int $maxAttempts = self::DEFAULT_MAX_ATTEMPTS,
        int $resendCooldownSeconds = self::DEFAULT_RESEND_COOLDOWN_SECONDS,
        ?callable $clock = null,
    ) {
        $this->ttlSeconds = max(60, $ttlSeconds);
        $this->maxAttempts = max(1, $maxAttempts);
        $this->resendCooldownSeconds = max(0, $resendCooldownSeconds);
        $this->clock = $clock !== null ? Closure::fromCallable($clock) : static fn (): int => time();
    }

    public function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function normalizeCode(string $rawCode): string
    {
        return preg_replace('/[\s-]+/', '', $rawCode) ?? '';
    }

    public function isValidFormat(string $code): bool
    {
        return preg_match('/^\d{6}$/', $code) === 1;
    }

    public function hashCode(string $code): string
    {
        return hash('sha256', $code);
    }

    public function verifyHash(string $plainCode, string $expectedHash): bool
    {
        return hash_equals(strtolower(trim($expectedHash)), $this->hashCode($plainCode));
    }

    public function expiresAt(): DateTimeImmutable
    {
        return (new DateTimeImmutable('@' . ($this->now() + $this->ttlSeconds)))
            ->setTimezone(new DateTimeZone('UTC'));
    }

    public function ttlMinutes(): int
    {
        return (int) ceil($this->ttlSeconds / 60);
    }

    public function maxAttempts(): int
    {
        return $this->maxAttempts;
    }

    public function isExpired(DateTimeImmutable $expiresAt): bool
    {
        return $expiresAt->getTimestamp() <= $this->now();
    }

    public function hasAttemptsRemaining(int $attempts): bool
    {
        return $attempts < $this->maxAttempts;
    }

    public function resendCooldownRemainingSeconds(DateTimeImmutable $lastSentAt): int
    {
        return max(0, ($lastSentAt->getTimestamp() + $this->resendCooldownSeconds) - $this->now());
    }

    private function now(): int
    {
        return (int) ($this->clock)();
    }
}
