<?php

declare(strict_types=1);

namespace App\PIM\Domain\Enum\Etim;

/**
 * ETIM feature types. Single-letter codes match the ETIM standard:
 *   A = Alphanumeric (short free text)
 *   L = Logical (boolean)
 *   N = Numeric (decimal)
 *   R = Range (min/max numeric pair)
 *   C = Coded (single value from a standard value list)
 *   M = Multi-select coded (array of codes)
 */
enum E_EtimFeatureType: string
{
    case Alphanumeric = 'A';
    case Logical      = 'L';
    case Numeric      = 'N';
    case Range        = 'R';
    case Coded        = 'C';
    case MultiSelect  = 'M';

    public function label(): string
    {
        return match ($this) {
            self::Alphanumeric => 'Text',
            self::Logical      => 'Yes / No',
            self::Numeric      => 'Number',
            self::Range        => 'Range',
            self::Coded        => 'Coded',
            self::MultiSelect  => 'Multi-select',
        };
    }

    public function isCoded(): bool
    {
        return $this === self::Coded || $this === self::MultiSelect;
    }

    public function isNumeric(): bool
    {
        return $this === self::Numeric;
    }

    public function isRange(): bool
    {
        return $this === self::Range;
    }

    public function isBoolean(): bool
    {
        return $this === self::Logical;
    }

    public function isText(): bool
    {
        return $this === self::Alphanumeric;
    }
}