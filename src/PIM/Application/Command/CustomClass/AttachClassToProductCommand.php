<?php

namespace App\PIM\Application\Command\CustomClass;

final readonly class AttachClassToProductCommand
{
    public function __construct(
        public int $productId,
        public int $classId,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}