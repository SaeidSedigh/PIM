<?php

namespace App\PIM\Application\Query\TradeItem;

final readonly class ListTradeItemsForProductQuery
{
    public function __construct(public int $productId) {}
}