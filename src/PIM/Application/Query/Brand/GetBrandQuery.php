<?php

namespace App\PIM\Application\Query\Brand;

final readonly class GetBrandQuery
{
    public function __construct(public int $brandId) {}
}