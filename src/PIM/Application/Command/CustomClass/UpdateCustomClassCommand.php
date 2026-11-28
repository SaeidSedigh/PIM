<?php

namespace App\PIM\Application\Command\CustomClass;

final readonly class UpdateCustomClassCommand
{
    public function __construct(
        public int $classId,
        public string $name,
        public ?string $description = null,
        public bool $isDeprecated = false,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}