<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Manufacturer;

final readonly class ManufacturerView
{
    public function __construct(
        public int $id,
        public int $workstationId,
        public string $name,
        public ?string $countryCode,
        public ?string $externalId,
        public bool $isActive,
        public int $brandCount,
        public string $createdAt,
    ) {}
}