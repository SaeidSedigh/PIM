<?php
namespace App\PIM\Application\Command\ProductCategory;

final readonly class AssignCategoryToProductCommand
{
    public function __construct(
        public int $productId,
        public int $categoryId,
        public int $sortOrder = 0,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}