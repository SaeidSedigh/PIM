<?php

declare(strict_types=1);

namespace App\PIM\Domain\Enum\Pricing;

enum E_VatType: string
{
    case Standard = 'STANDARD';
    case Reduced  = 'REDUCED';
    case Exempt   = 'EXEMPT';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Standard rate',
            self::Reduced  => 'Reduced rate',
            self::Exempt   => 'Exempt / zero-rated',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Standard => 'bg-primary',
            self::Reduced  => 'bg-info text-dark',
            self::Exempt   => 'bg-secondary',
        };
    }
}