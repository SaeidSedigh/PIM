<?php

declare(strict_types=1);

namespace App\PIM\Application\Query\Product;

use App\PIM\Domain\Enum\Product\E_ProductStatus;

final readonly class ListProductsQuery
{
    /**
     * @param E_ProductStatus[] $statuses
     * @param int[] $categoryIds
     */
    public function __construct(
        public array $statuses = [],
        public array $categoryIds = [],
        public ?int $manufacturerId = null,
        public ?int $brandId = null,
        public ?string $search = null,
        public int $limit = 100,
        public int $offset = 0,
    ) {}
}