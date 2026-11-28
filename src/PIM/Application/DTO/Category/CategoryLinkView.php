<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Category;

final readonly class CategoryLinkView
{
    public function __construct(
        public int $categoryId,
        public string $categoryCode,
        public string $categoryName,
        public string $categoryPath,
        public bool $isPrimary,
        public int $sortOrder,
    ) {}
}