<?php

namespace App\PIM\Application\Query\Pricing;

final readonly class ListPriceListsQuery
{
    public function __construct(public bool $onlyActive = false) {}
}