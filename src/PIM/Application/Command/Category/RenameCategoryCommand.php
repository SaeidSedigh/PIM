<?php

namespace App\PIM\Application\Command\Category;

final readonly class RenameCategoryCommand
{
    public function __construct(
        public int $categoryId,
        public string $language,
        public string $name,
        public ?string $description = null,
        public ?string $slug = null,          // null = regenerate from name
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
        public ?string $workStationId = null
    ) {}
}