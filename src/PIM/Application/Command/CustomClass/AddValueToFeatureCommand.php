<?php

namespace App\PIM\Application\Command\CustomClass;

final readonly class AddValueToFeatureCommand
{
    public function __construct(
        public int $featureId,
        public string $code,
        public string $label,
        public int $sortOrder = 0,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}