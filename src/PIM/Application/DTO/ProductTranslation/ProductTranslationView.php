<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\ProductTranslation;

final readonly class ProductTranslationView
{
    public function __construct(
        public string $language,
        public string $languageLabel,
        public string $title,
        public ?string $subtitle,
        public ?string $shortDescription,
        public ?string $longDescription,
        public ?string $marketingText,
        public ?string $webText,
        public string $translationStatus,
        public string $translationStatusLabel,
        public string $translationStatusBadgeClass,
        public ?string $slug,
        public ?string $seoTitle,
        public ?string $seoDescription,
        public ?string $seoKeywords,
        public bool $hasTranslation,
        public bool $hasSeo,
    ) {}
}