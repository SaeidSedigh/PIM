<?php

namespace App\PIM\Application\Command\CustomClass;

final readonly class DetachClassFromProductCommand
{
    public function __construct(
        public int $attachmentId,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
        ) {}
}