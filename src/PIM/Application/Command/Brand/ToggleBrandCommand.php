<?php

namespace App\PIM\Application\Command\Brand;

final readonly class ToggleBrandCommand
{
    public function __construct(
        public int $brandId,
        public bool $activate,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
        public ?string $workStationId = null
    ) {}
}