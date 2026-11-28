<?php

declare(strict_types=1);

namespace App\PIM\Application\Query\Product;


final readonly class GetProductQuery
{
    public function __construct(public int $productId) {}
}