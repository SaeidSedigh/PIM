<?php

namespace App\PIM\Application\Command\Channel;

use App\PIM\Domain\Enum\Channel\E_ChannelType;

final readonly class UpdateChannelCommand
{
    public function __construct(
        public int $channelId,
        public string $name,
        public E_ChannelType $type,
        public ?string $baseUrl = null,
        public int $sortOrder = 0,
        public bool $isActive = true,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}