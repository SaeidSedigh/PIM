<?php

namespace App\PIM\Application\Query\CustomClass;

final readonly class GetCustomClassQuery
{
    public function __construct(public int $classId) {}
}