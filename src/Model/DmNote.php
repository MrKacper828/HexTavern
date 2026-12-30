<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final class DmNote
{
    /** @var list<string> */
    public const ALLOWED_TABS = ['story', 'encounters', 'loot', 'notes'];
    public const MAX_CONTENT_LENGTH = 20000;

    public function __construct(
        private readonly int $id,
        private readonly int $campaignId,
        private readonly string $tabKey,
        private readonly string $content,
        private readonly DateTimeImmutable $updatedAt,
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

    public function tabKey(): string
    {
        return $this->tabKey;
    }

    public function content(): string
    {
        return $this->content;
    }

    public function updatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public static function isValidTabKey(string $tabKey): bool
    {
        return in_array($tabKey, self::ALLOWED_TABS, true);
    }
}
