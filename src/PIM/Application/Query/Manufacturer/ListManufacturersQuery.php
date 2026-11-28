<?php

namespace App\PIM\Application\Query\Manufacturer;

final readonly class ListManufacturersQuery
{
    public function __construct(public bool $onlyActive = false) {}
}