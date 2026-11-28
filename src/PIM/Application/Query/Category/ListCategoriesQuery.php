<?php

namespace App\PIM\Application\Query\Category;

final readonly class ListCategoriesQuery
{
    public function __construct(public bool $onlyActive = false) {}
}