<?php

namespace App\PIM\Application\Command\Category;

final readonly class DeleteCategoryCommand
{
    public function __construct(
        public int $categoryId,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
        public ?string $workStationId = null) {}
}