<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Category;

final readonly class CategoryTreeNode
{
    /** @param CategoryTreeNode[] $children */
    public function __construct(
        public CategoryView $category,
        public array $children,
    ) {}
}