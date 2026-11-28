<?php

namespace App\PIM\Application\Command\Category;

final readonly class MoveCategoryCommand
{
    public function __construct(
        public int $categoryId,
        public ?int $newParentId,       // null = make root
        public int $newSortOrder = 0,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
        public ?string $workStationId = null
    ) {}
}