<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Product\Language;

final class LanguageList
{
    /** ISO 639-1 codes offered in the language picker. Extended by editing this list. */
    public const COMMON = [
        'en' => 'English',
        'de' => 'German',
        'fr' => 'French',
        'es' => 'Spanish',
        'it' => 'Italian',
        'nl' => 'Dutch',
        'pl' => 'Polish',
        'pt' => 'Portuguese',
        'ar' => 'Arabic',
        'fa' => 'Persian',
        'tr' => 'Turkish',
        'ru' => 'Russian',
        'zh' => 'Chinese',
        'ja' => 'Japanese',
    ];

    public static function label(string $code): string
    {
        return self::COMMON[$code] ?? strtoupper($code);
    }

    public static function isValid(string $code): bool
    {
        return (bool) preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $code);
    }

    /** @return array<string, string> codes not yet present on the product */
    public static function availableFor(array $existingCodes): array
    {
        return array_diff_key(self::COMMON, array_flip($existingCodes));
    }
}