<?php

namespace App\PIM\Application\Query\Manufacturer;

final readonly class GetManufacturerQuery
{
    public function __construct(public int $manufacturerId) {}
}