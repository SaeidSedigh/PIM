<?php

namespace App\PIM\Application\Command\CustomClass;

final readonly class DeleteCustomClassCommand
{
    public function __construct(
        public int $classId,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}