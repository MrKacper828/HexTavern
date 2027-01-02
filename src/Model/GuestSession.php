<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final class GuestSession
{
    public const ACTIVE_WINDOW_SECONDS = 14400;
    public const ONLINE_THRESHOLD_SECONDS = 35;
    public const TOUCH_INTERVAL_SECONDS = 15;

    public function __construct(
        private readonly int $id,
        private readonly int $campaignId,
        private readonly ?int $characterId,
        private readonly string $guestName,
        private readonly DateTimeImmutable $joinedAt,
        private readonly DateTimeImmutable $lastSeenAt,
        private readonly ?DateTimeImmutable $kickedAt = null,
        private readonly ?DateTimeImmutable $leftAt = null,
        private readonly ?string $characterName = null,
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

    public function characterId(): ?int
    {
        return $this->characterId;
    }

    public function guestName(): string
    {
        return $this->guestName;
    }

    public function joinedAt(): DateTimeImmutable
    {
        return $this->joinedAt;
    }

    public function lastSeenAt(): DateTimeImmutable
    {
        return $this->lastSeenAt;
    }

    public function kickedAt(): ?DateTimeImmutable
    {
        return $this->kickedAt;
    }

    public function leftAt(): ?DateTimeImmutable
    {
        return $this->leftAt;
    }

    public function characterName(): ?string
    {
        return $this->characterName;
    }

    public function isKicked(): bool
    {
        return $this->kickedAt !== null;
    }

    public function hasLeft(): bool
    {
        return $this->leftAt !== null;
    }

    public function isActive(): bool
    {
        return $this->kickedAt === null && $this->leftAt === null;
    }

    public function isOnline(?DateTimeImmutable $now = null): bool
    {
        if (!$this->isActive()) {
            return false;
        }

        $reference = $now ?? new DateTimeImmutable();

        return ($reference->getTimestamp() - $this->lastSeenAt->getTimestamp()) <= self::ONLINE_THRESHOLD_SECONDS;
    }

    public function shouldTouchLastSeen(?DateTimeImmutable $now = null): bool
    {
        $reference = $now ?? new DateTimeImmutable();

        return ($reference->getTimestamp() - $this->lastSeenAt->getTimestamp()) >= self::TOUCH_INTERVAL_SECONDS;
    }

    /**
     * @return array{
     *     id: int,
     *     guest_name: string,
     *     character_id: int|null,
     *     character_name: string|null,
     *     is_online: bool,
     *     joined_at: string,
     *     last_seen_at: string
     * }
     */
    public function toApiArray(?DateTimeImmutable $now = null): array
    {
        return [
            'id' => $this->id,
            'guest_name' => $this->guestName,
            'character_id' => $this->characterId,
            'character_name' => $this->characterName,
            'is_online' => $this->isOnline($now),
            'joined_at' => $this->joinedAt->format(DATE_ATOM),
            'last_seen_at' => $this->lastSeenAt->format(DATE_ATOM),
        ];
    }
}
