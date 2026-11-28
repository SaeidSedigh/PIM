<?php

declare(strict_types=1);

namespace App\PIM\Application\Command\CustomClass;

final readonly class CreateCustomClassCommand
{
    public function __construct(
        public int $workstationId,
        public string $code,
        public string $name,
        public ?string $description = null,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}