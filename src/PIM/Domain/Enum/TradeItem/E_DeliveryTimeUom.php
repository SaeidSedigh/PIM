<?php

declare(strict_types=1);

namespace App\PIM\Domain\Enum\TradeItem;

enum E_DeliveryTimeUom: string
{
    case Hour = 'HOUR';
    case Day  = 'DAY';
    case Week = 'WEEK';

    public function label(): string
    {
        return match ($this) {
            self::Hour => 'Hour(s)',
            self::Day  => 'Day(s)',
            self::Week => 'Week(s)',
        };
    }
}