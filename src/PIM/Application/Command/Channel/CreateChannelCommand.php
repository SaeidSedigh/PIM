<?php

declare(strict_types=1);

namespace App\PIM\Application\Command\Channel;

use App\PIM\Domain\Enum\Channel\E_ChannelType;

final readonly class CreateChannelCommand
{
    public function __construct(
        public int $workstationId,
        public string $code,
        public string $name,
        public E_ChannelType $type,
        public ?string $baseUrl = null,
        public int $sortOrder = 0,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}