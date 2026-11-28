<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Product;

final readonly class ProductApiListResult
{
    /** @param ProductApiView[] $items */
    public function __construct(
        public array $items,
        public ProductApiListMeta $meta,
    ) {}
}