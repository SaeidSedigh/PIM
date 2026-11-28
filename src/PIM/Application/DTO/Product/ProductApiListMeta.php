<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Product;

final readonly class ProductApiListMeta
{
    public function __construct(
        public int $total,
        public int $page,
        public int $perPage,
        public bool $hasMore,
        public ?string $updatedSince,
    ) {}
}