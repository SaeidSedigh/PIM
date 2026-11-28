<?php

declare(strict_types=1);

namespace App\PIM\Application\Service\AdvancedSearch;

use App\PIM\Application\DTO\Application\AdvancedSearch\ParsedProductFilters;
use App\PIM\Domain\Enum\Product\E_ProductStatus;

/**
 * Parses advanced search strings like:
 *   status:PUBLISHED|DRAFT manufacturer:Sony gtin:123* playstation 5
 *
 * - Operators are `key:value`
 * - `status:` accepts pipe-separated values
 * - Any token without `key:` (or unrecognized keys) becomes part of freeText
 * - Wildcards `*` are preserved; the repository converts them to LIKE
 */
final class ProductSearchFilterParser
{
    private const KNOWN_KEYS = ['status', 'manufacturer', 'brand', 'gtin', 'code'];

    public function parse(?string $raw): ParsedProductFilters
    {
        if ($raw === null || trim($raw) === '') {
            return new ParsedProductFilters();
        }

        $statuses = [];
        $manufacturerName = null;
        $brandName = null;
        $gtin = null;
        $code = null;
        $freeTextParts = [];

        // Tokenize on whitespace, respecting quotes for values with spaces
        preg_match_all('/([a-zA-Z_]+):("[^"]*"|\S+)|("[^"]*"|\S+)/', $raw, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            if (isset($match[1]) && $match[1] !== '') {
                $key = strtolower($match[1]);
                $value = trim($match[2], '"');

                if (!in_array($key, self::KNOWN_KEYS, true)) {
                    $freeTextParts[] = $match[0];
                    continue;
                }

                switch ($key) {
                    case 'status':
                        foreach (explode('|', $value) as $s) {
                            $enum = E_ProductStatus::tryFrom(strtoupper(trim($s)));
                            if ($enum !== null) {
                                $statuses[] = $enum;
                            }
                        }
                        break;
                    case 'manufacturer':
                        $manufacturerName = $value;
                        break;
                    case 'brand':
                        $brandName = $value;
                        break;
                    case 'gtin':
                        $gtin = $value;
                        break;
                    case 'code':
                        $code = $value;
                        break;
                }
            } else {
                $token = trim($match[3] ?? '', '"');
                if ($token !== '') {
                    $freeTextParts[] = $token;
                }
            }
        }

        return new ParsedProductFilters(
            statuses: $statuses,
            manufacturerName: $manufacturerName,
            brandName: $brandName,
            gtin: $gtin,
            code: $code,
            freeText: $freeTextParts !== [] ? implode(' ', $freeTextParts) : null,
        );
    }
}