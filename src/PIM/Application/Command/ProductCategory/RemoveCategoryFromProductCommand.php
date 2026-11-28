<?php

namespace App\PIM\Application\Command\ProductCategory;

final readonly class RemoveCategoryFromProductCommand
{
    public function __construct(
        public int $productId,
        public int $categoryId,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}