<?php

namespace App\PIM\Application\Command\Etim;

final readonly class DeleteEtimFeatureCommand
{
    public function __construct(
        public int $etimFeatureId,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}