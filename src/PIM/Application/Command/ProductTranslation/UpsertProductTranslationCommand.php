<?php

declare(strict_types=1);

namespace App\PIM\Application\Command\ProductTranslation;

use App\PIM\Domain\Enum\Product\E_TranslationStatus;

final readonly class UpsertProductTranslationCommand
{
    public function __construct(
        public int $productId,
        public string $language,
        public string $title,
        public ?string $subtitle,
        public ?string $shortDescription,
        public ?string $longDescription,
        public ?string $marketingText,
        public ?string $webText,
        public E_TranslationStatus $translationStatus,
        // SEO fields (same language)
        public string $slug,
        public ?string $seoTitle,
        public ?string $seoDescription,
        public ?string $seoKeywords,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}