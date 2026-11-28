<?php

declare(strict_types=1);

namespace App\PIM\Application\Command\Manufacturer;

final readonly class ToggleManufacturerCommand
{
    public function __construct(
        public int $manufacturerId,
        public bool $activate,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}