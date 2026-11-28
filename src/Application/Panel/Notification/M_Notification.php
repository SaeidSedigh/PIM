<?php

declare(strict_types=1);

namespace App\Application\Panel\Notification;

final class M_Notification
{
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly ?string $body = null,
        public readonly E_NotificationLevel $level = E_NotificationLevel::Info,
        public readonly ?string $link = null,           // optional URL when clicked
        public readonly ?\DateTimeImmutable $createdAt = null,
        public readonly bool $read = false,
        public readonly ?string $source = null,         // 'import', 'stock', 'system', …
        public readonly array $context = [],            // arbitrary data for renderer
    ) {}

    public function isUnread(): bool
    {
        return !$this->read;
    }
}