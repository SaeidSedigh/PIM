<?php

namespace App\PIM\Application\Command\Etim;

final readonly class FillEtimFeatureValueCommand
{
    public function __construct(
        public int $etimFeatureId,
        public mixed $value,
        public bool $notApplicable = false,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}