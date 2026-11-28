<?php

declare(strict_types=1);

namespace App\PIM\Application\Command\Manufacturer;

final readonly class CreateManufacturerCommand
{
    public function __construct(
        public int $workstationId,
        public string $name,
        public ?string $countryCode = null,
        public ?string $externalId = null,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}