<?php

namespace App\PIM\Application\Query\Pricing;

final readonly class ListTradeItemVatsQuery
{
    public function __construct(public int $tradeItemId) {}
}