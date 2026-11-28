<?php

namespace App\PIM\Application\Command\Etim;

final readonly class DetachEtimClassCommand
{
    public function __construct(
        public int $etimClassId,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}