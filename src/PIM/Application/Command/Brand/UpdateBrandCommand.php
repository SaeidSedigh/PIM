<?php

namespace App\PIM\Application\Command\Brand;

final readonly class UpdateBrandCommand
{
    public function __construct(
        public int $brandId,
        public string $name,
        public int $manufacturerId,
        public ?string $logoUrl = null,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
        public ?string $workStationId = null
    ) {}
}