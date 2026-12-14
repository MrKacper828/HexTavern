<?php

declare(strict_types=1);

namespace App\Service;

use Closure;

/**
 * File-backed sliding-window rate limiter for failed login attempts.
 */
final class LoginRateLimiter
{
    private int $maxAttempts;
    private int $maxIpAttempts;
    private int $windowSeconds;
    private string $storageDir;
    private Closure $clock;

    public function __construct(
        int $maxAttempts = 5,
        int $windowSeconds = 900,
        ?string $storageDir = null,
        ?callable $clock = null,
        ?int $maxIpAttempts = null,
    ) {
        $this->maxAttempts = max(1, $maxAttempts);
        $this->maxIpAttempts = max($this->maxAttempts, $maxIpAttempts ?? ($this->maxAttempts * 3));
        $this->windowSeconds = max(1, $windowSeconds);
        $this->storageDir = rtrim($storageDir ?? (sys_get_temp_dir() . '/hextavern_rate_limit'), '/\\');
        $this->clock = $clock !== null ? Closure::fromCallable($clock) : static fn (): int => time();
    }

    public function isBlocked(string $ip, string $email): bool
    {
        return $this->retryAfterSeconds($ip, $email) > 0;
    }

    public function retryAfterSeconds(string $ip, string $email): int
    {
        $now = $this->now();
        $cutoff = $now - $this->windowSeconds;
        $maxRetryAfter = 0;

        foreach ($this->buildBuckets($ip, $email) as $bucket) {
            $timestamps = $this->readRecentTimestamps($this->bucketFilePath($bucket['key']), $cutoff);
            if (count($timestamps) < $bucket['limit']) {
                continue;
            }

            $oldest = min($timestamps);
            $retryAfter = max(1, $oldest + $this->windowSeconds - $now);
            if ($retryAfter > $maxRetryAfter) {
                $maxRetryAfter = $retryAfter;
            }
        }

        return $maxRetryAfter;
    }

    public function recordFailure(string $ip, string $email): void
    {
        if (!is_dir($this->storageDir) && !@mkdir($this->storageDir, 0700, true) && !is_dir($this->storageDir)) {
            return;
        }

        $now = $this->now();
        $cutoff = $now - $this->windowSeconds;

        foreach ($this->buildBuckets($ip, $email) as $bucket) {
            $path = $this->bucketFilePath($bucket['key']);
            $handle = @fopen($path, 'c+');
            if ($handle === false) {
                continue;
            }

            try {
                if (!flock($handle, LOCK_EX)) {
                    continue;
                }

                $raw = stream_get_contents($handle);
                $timestamps = $this->filterRecentTimestamps(
                    $this->decodeTimestamps(is_string($raw) ? $raw : ''),
                    $cutoff,
                );
                $timestamps[] = $now;

                ftruncate($handle, 0);
                rewind($handle);
                fwrite($handle, json_encode($timestamps, JSON_THROW_ON_ERROR));
                fflush($handle);
            } finally {
                flock($handle, LOCK_UN);
                fclose($handle);
            }
        }
    }

    public function clear(string $ip, string $email): void
    {
        $normalizedEmail = $this->normalizeEmail($email);
        if ($normalizedEmail === '') {
            return;
        }

        $pairKey = 'pair:' . $this->normalizeIp($ip) . '|' . $normalizedEmail;
        $path = $this->bucketFilePath($pairKey);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * @return list<array{key: string, limit: int}>
     */
    private function buildBuckets(string $ip, string $email): array
    {
        $normalizedIp = $this->normalizeIp($ip);
        $normalizedEmail = $this->normalizeEmail($email);

        $buckets = [
            ['key' => 'ip:' . $normalizedIp, 'limit' => $this->maxIpAttempts],
        ];

        if ($normalizedEmail !== '') {
            $buckets[] = ['key' => 'pair:' . $normalizedIp . '|' . $normalizedEmail, 'limit' => $this->maxAttempts];
        }

        return $buckets;
    }

    private function normalizeIp(string $ip): string
    {
        $trimmed = trim($ip);

        return $trimmed !== '' ? $trimmed : 'unknown';
    }

    private function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    private function bucketFilePath(string $key): string
    {
        return $this->storageDir . '/' . hash('sha256', $key) . '.json';
    }

    private function now(): int
    {
        return (int) ($this->clock)();
    }

    /**
     * @return list<int>
     */
    private function readRecentTimestamps(string $path, int $cutoff): array
    {
        if (!is_file($path)) {
            return [];
        }

        $handle = @fopen($path, 'r');
        if ($handle === false) {
            return [];
        }

        try {
            if (!flock($handle, LOCK_SH)) {
                return [];
            }

            $raw = stream_get_contents($handle);
            return $this->filterRecentTimestamps(
                $this->decodeTimestamps(is_string($raw) ? $raw : ''),
                $cutoff,
            );
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * @return list<int>
     */
    private function decodeTimestamps(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return [];
        }

        $decoded = json_decode($trimmed, true);
        if (!is_array($decoded)) {
            return [];
        }

        $timestamps = [];
        foreach ($decoded as $item) {
            if (is_int($item)) {
                $timestamps[] = $item;
            }
        }

        return $timestamps;
    }

    /**
     * @param list<int> $timestamps
     * @return list<int>
     */
    private function filterRecentTimestamps(array $timestamps, int $cutoff): array
    {
        return array_values(array_filter(
            $timestamps,
            static fn (int $ts): bool => $ts > $cutoff,
        ));
    }
}
