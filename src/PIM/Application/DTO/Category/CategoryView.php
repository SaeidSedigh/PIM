<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Category;

final readonly class CategoryView
{
    public function __construct(
        public int $id,
        public int $workstationId,
        public ?int $parentId,
        public string $code,
        public string $path,
        public int $depth,
        public int $sortOrder,
        public bool $isActive,
        public string $name,
        public string $slug,
        public string $createdAt,
    ) {}
}