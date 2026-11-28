<?php

namespace App\PIM\Application\Command\Channel;

final readonly class PublishProductToChannelCommand
{
    public function __construct(
        public int $productId,
        public int $channelId,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}