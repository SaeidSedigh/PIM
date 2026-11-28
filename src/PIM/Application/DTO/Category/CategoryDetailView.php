<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Category;

final readonly class CategoryDetailView
{
    /** @param array<string, CategoryTranslationView> $translations keyed by language */
    public function __construct(
        public CategoryView $category,
        public array $translations,
        public int $childCount,
        public int $descendantCount,
    ) {}
}