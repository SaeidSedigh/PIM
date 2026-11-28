<?php

namespace App\PIM\Application\Query\Etim;

final readonly class ListEtimClassesForProductQuery
{
    public function __construct(public int $productId) {}
}