<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Product;

final class ProductApiListMeta
{
    // src/PIM/Application/DTO/Product/ProductApiListMeta.php
    /**
     * @param array<string, list<array{
     *     code: string,
     *     name: string,
     *     path: string,
     *     isActive: bool
     * }>> $allCategories  locale => category list
     */
    public function __construct(
        public readonly int     $total,
        public readonly int     $page,
        public readonly int     $perPage,
        public readonly bool    $hasMore,
        public readonly ?string $updatedSince,
        public readonly array   $allCategories = [],
    ) {}

    public function toArray(): array
    {
        return [
            'total'         => $this->total,
            'page'          => $this->page,
            'perPage'       => $this->perPage,
            'hasMore'       => $this->hasMore,
            'updatedSince'  => $this->updatedSince,
            'allCategories' => $this->allCategories,
        ];
    }
}
