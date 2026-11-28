<?php

namespace App\PIM\Application\Command\CustomClass;

final readonly class RemoveValueFromFeatureCommand
{
    public function __construct(
        public int $valueId,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,) {}
}