<?php

namespace App\PIM\Application\DTO\Channel;

final readonly class ChannelView
{
    public function __construct(
        public int $id,
        public string $code,
        public string $name,
        public string $type,
        public string $typeLabel,
        public string $typeBadgeClass,
        public ?string $baseUrl,
        public int $sortOrder,
        public bool $isActive,
        public int $productCount,
        public int $syncedCount,
        public int $pendingCount,
        public int $failedCount,
        public string $createdAt,
    ) {}
}