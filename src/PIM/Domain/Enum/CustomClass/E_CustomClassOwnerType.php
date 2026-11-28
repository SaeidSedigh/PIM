<?php

declare(strict_types=1);

namespace App\PIM\Domain\Enum\CustomClass;
// The diagram's OwnerType enum.
//  It is not the same as App\DAM\Domain\Asset\Enum\E_OwnerType (which was never created because Epic 4 used a single nullable FK).
//  This enum is for custom_class_attachments and will be for future polymorphic tables.


enum E_CustomClassOwnerType: string
{
    case Product   = 'PRODUCT';
    case TradeItem = 'TRADE_ITEM';   // reserved for Phase 2.2

    public function label(): string
    {
        return match ($this) {
            self::Product   => 'Product',
            self::TradeItem => 'Trade item',
        };
    }
}