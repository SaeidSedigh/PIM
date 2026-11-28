<?php

declare(strict_types=1);

namespace App\PIM\Application\Command\Category;

final readonly class CreateCategoryCommand
{
    public function __construct(
        public int $workstationId,
        public string $code,
        public ?int $parentId,
        public string $language,
        public string $name,
        public ?string $description = null,
        public int $sortOrder = 0,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}