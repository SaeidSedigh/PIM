<?php

declare(strict_types=1);

namespace App\PIM\Application\Query\Product;

final readonly class ListPublishedProductsForApiQuery
{
    public function __construct(
        public int $page = 1,
        public int $perPage = 50,
        public ?\DateTimeImmutable $updatedSince = null,
    ) {}
}