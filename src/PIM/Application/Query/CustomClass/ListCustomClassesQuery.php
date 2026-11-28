<?php

declare(strict_types=1);

namespace App\PIM\Application\Query\CustomClass;

final readonly class ListCustomClassesQuery
{
    public function __construct(public bool $includeDeprecated = false) {}
}