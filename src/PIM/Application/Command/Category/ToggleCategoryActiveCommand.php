<?php

namespace App\PIM\Application\Command\Category;

final readonly class ToggleCategoryActiveCommand
{
    public function __construct(
        public int $categoryId,
        public bool $activate,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
        public ?string $workStationId = null
    ) {}
}