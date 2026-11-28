<?php

declare(strict_types=1);

namespace App\PIM\Application\Service\Channel\Message;

final readonly class SyncProductToChannelMessage
{
    public function __construct(
        public int $productId,
        public int $channelId,
        public bool $isRetry = false,
    ) {}
}