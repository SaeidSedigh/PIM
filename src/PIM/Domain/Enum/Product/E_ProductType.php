<?php

declare(strict_types=1);

namespace App\PIM\Domain\Enum\Product;

enum E_ProductType: string
{
    case Regular = 'REGULAR';
    case Virtual = 'VIRTUAL';

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Regular',
            self::Virtual => 'Virtual',
        };
    }
}