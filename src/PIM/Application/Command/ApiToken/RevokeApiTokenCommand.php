<?php

declare(strict_types=1);

namespace App\PIM\Application\Command\ApiToken;

final readonly class RevokeApiTokenCommand
{
    public function __construct(public int $tokenId,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
        public ?string $workStationId = null) {}
}