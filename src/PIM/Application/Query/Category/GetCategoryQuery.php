<?php

namespace App\PIM\Application\Query\Category;

final readonly class GetCategoryQuery
{
    public function __construct(public int $categoryId) {}
}