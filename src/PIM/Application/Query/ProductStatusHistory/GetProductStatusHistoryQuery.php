<?php

namespace App\PIM\Application\Query\ProductStatusHistory;

final readonly class GetProductStatusHistoryQuery
{
    public function __construct(public int $productId) {}
}