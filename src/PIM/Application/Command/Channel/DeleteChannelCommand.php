<?php
namespace App\PIM\Application\Command\Channel;

final readonly class DeleteChannelCommand
{
    public function __construct(
        public int $channelId,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,) {}
}