<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\ProductTranslation;

final readonly class ProductTranslationTabView
{
    /**
     * @param ProductTranslationView[] $translations keyed by language
     * @param array<string, string> $availableLanguages language => label
     */
    public function __construct(
        public array $translations,
        public array $availableLanguages,
    ) {}
}