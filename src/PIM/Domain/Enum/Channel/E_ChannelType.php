<?php

declare(strict_types=1);

namespace App\PIM\Domain\Enum\Channel;

enum E_ChannelType: string
{
    case Web         = 'WEB';
    case Marketplace = 'MARKETPLACE';
    case PartnerApi  = 'PARTNER_API';
    case Pos         = 'POS';
    case Print       = 'PRINT';
    case Other       = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::Web         => 'Website',
            self::Marketplace => 'Marketplace',
            self::PartnerApi  => 'Partner API',
            self::Pos         => 'Point of Sale',
            self::Print       => 'Print catalog',
            self::Other       => 'Other',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Web         => 'bg-primary',
            self::Marketplace => 'bg-info text-dark',
            self::PartnerApi  => 'bg-secondary',
            self::Pos         => 'bg-light text-dark border',
            self::Print       => 'bg-light text-dark border',
            self::Other       => 'bg-light text-dark border',
        };
    }
}