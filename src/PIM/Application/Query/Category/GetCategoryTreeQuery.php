<?php

namespace App\PIM\Application\Query\Category;

final readonly class GetCategoryTreeQuery
{
    public function __construct(public bool $onlyActive = false) {}
}