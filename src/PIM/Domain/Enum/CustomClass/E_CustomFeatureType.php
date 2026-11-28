<?php

declare(strict_types=1);

namespace App\PIM\Domain\Enum\CustomClass;

/**
 * Feature data types. The single-letter codes (A, L, N, R, T, B, D, M, I)
 * are the BMEcat/ETIM specification codes, used by importers and external
 * systems. The `label()` method returns a human-readable name.
 *
 *   A = Alphanumeric (free text, short)
 *   L = Logical (boolean)
 *   N = Numeric (decimal)
 *   R = Range (min / max numeric pair)
 *   T = Text (long free text)
 *   B = Big text (extra long)
 *   D = Date
 *   M = Multi-select (many coded values)
 *   I = Interval (numeric with min/max/step)
 */
enum E_CustomFeatureType: string
{
    case AlphaNumeric = 'A';
    case Logical      = 'L';
    case Numeric      = 'N';
    case Range        = 'R';
    case Text         = 'T';
    case BigText      = 'B';
    case Date         = 'D';
    case MultiSelect  = 'M';
    case Interval     = 'I';

    public function label(): string
    {
        return match ($this) {
            self::AlphaNumeric => 'Text',
            self::Logical      => 'Yes / No',
            self::Numeric      => 'Number',
            self::Range        => 'Range',
            self::Text         => 'Long text',
            self::BigText      => 'Very long text',
            self::Date         => 'Date',
            self::MultiSelect  => 'Multiple choice',
            self::Interval     => 'Interval',
        };
    }

    /** Whether this feature type uses a coded value list (`custom_values`). */
    public function isCoded(): bool
    {
        return match ($this) {
            self::AlphaNumeric, self::MultiSelect => true,
            default => false,
        };
    }

    /** Whether this feature type stores a numeric value. */
    public function isNumeric(): bool
    {
        return match ($this) {
            self::Numeric, self::Interval => true,
            default => false,
        };
    }

    /** Whether this feature type stores a range (min / max). */
    public function isRange(): bool
    {
        return $this === self::Range;
    }

    /** Whether this feature type stores a date value. */
    public function isDate(): bool
    {
        return $this === self::Date;
    }

    /** Whether this feature type stores a boolean. */
    public function isBoolean(): bool
    {
        return $this === self::Logical;
    }

    /** Whether this feature type stores free text. */
    public function isText(): bool
    {
        return match ($this) {
            self::Text, self::BigText => true,
            default => false,
        };
    }
}