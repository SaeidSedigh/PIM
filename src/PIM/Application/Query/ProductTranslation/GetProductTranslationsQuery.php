<?php

declare(strict_types=1);

namespace App\PIM\Application\Query\ProductTranslation;

final readonly class GetProductTranslationsQuery
{
    public function __construct(public int $productId) {}
}