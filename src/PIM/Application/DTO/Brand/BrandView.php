<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Brand;

final readonly class BrandView
{
    public function __construct(
        public int $id,
        public int $workstationId,
        public string $name,
        public int $manufacturerId,
        public string $manufacturerName,
        public ?string $logoUrl,
        public bool $isActive,
        public string $createdAt,
    ) {}
}