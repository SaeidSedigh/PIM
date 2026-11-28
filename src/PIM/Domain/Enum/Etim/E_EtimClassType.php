<?php

declare(strict_types=1);

namespace App\PIM\Domain\Enum\Etim;

enum E_EtimClassType: string
{
    case Regular   = 'REGULAR';
    case Modelling = 'MODELLING';

    public function label(): string
    {
        return match ($this) {
            self::Regular   => 'Regular class',
            self::Modelling => 'Modelling class',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Regular   => 'bg-primary',
            self::Modelling => 'bg-info text-dark',
        };
    }
}