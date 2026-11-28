<?php

declare(strict_types=1);

namespace App\PIM\Application\Query\Product;

final readonly class GetPublishedProductForApiQuery
{
    public function __construct(public string $code) {}
}