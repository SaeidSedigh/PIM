<?php

namespace App\PIM\Application\Command\ProductCategory;

final readonly class SetPrimaryCategoryCommand
{
    public function __construct(
        public int $productId,
        public int $categoryId,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}