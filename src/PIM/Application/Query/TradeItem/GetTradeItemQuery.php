<?php

namespace App\PIM\Application\Query\TradeItem;

final readonly class GetTradeItemQuery
{
    public function __construct(public int $tradeItemId) {}
}