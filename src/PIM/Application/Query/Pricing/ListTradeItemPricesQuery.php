<?php

namespace App\PIM\Application\Query\Pricing;

final readonly class ListTradeItemPricesQuery
{
    public function __construct(public int $tradeItemId) {}
}