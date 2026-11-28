<?php

namespace App\PIM\Application\Query\Brand;

final readonly class ListBrandsQuery
{
    public function __construct(
        public ?int $manufacturerId = null,
        public bool $onlyActive = false,
    ) {}
}