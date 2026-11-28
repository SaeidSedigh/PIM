<?php

declare(strict_types=1);

namespace App\PIM\Domain\Enum\Product;

enum E_ProductKind: string
{
    case Physical = 'PHYSICAL';
    case Service  = 'SERVICE';
    case Licence  = 'LICENCE';
    case Contract = 'CONTRACT';

    public function label(): string
    {
        return match ($this) {
            self::Physical => 'Physical',
            self::Service  => 'Service',
            self::Licence  => 'Licence',
            self::Contract => 'Contract',
        };
    }
}