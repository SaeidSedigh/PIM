<?php

namespace App\PIM\Application\DTO\Channel;

final readonly class ProductChannelStateView
{
    public function __construct(
        public int $stateId,
        public int $channelId,
        public string $channelCode,
        public string $channelName,
        public string $channelType,
        public string $syncStatus,
        public string $syncStatusLabel,
        public string $syncStatusBadgeClass,
        public ?string $externalId,
        public ?string $lastSyncedAt,
        public ?string $lastError,
        public int $retryCount,
    ) {}
}