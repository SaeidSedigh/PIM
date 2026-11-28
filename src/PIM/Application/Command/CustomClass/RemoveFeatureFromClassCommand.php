<?php

namespace App\PIM\Application\Command\CustomClass;

final readonly class RemoveFeatureFromClassCommand
{
    public function __construct(
        public int $featureId,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
        ) {}
}