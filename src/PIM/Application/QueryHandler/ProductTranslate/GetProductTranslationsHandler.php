<?php

declare(strict_types=1);

namespace App\PIM\Application\QueryHandler\ProductTranslate;

use App\PIM\Application\DTO\ProductTranslation\ProductTranslationTabView;
use App\PIM\Application\DTO\ProductTranslation\ProductTranslationView;
use App\PIM\Application\Query\ProductTranslation\GetProductTranslationsQuery;
use App\PIM\Domain\Entity\Product\Language\LanguageList;
use App\PIM\Domain\Repository\I_ProductRepository;

final readonly class GetProductTranslationsHandler
{
    public function __construct(private I_ProductRepository $products) {}

    public function __invoke(GetProductTranslationsQuery $query): ProductTranslationTabView
    {
        $product = $this->products->findOneById($query->productId)
            ?? throw new \DomainException('Product not found.');

        $translations = [];
        foreach ($product->getTranslations() as $t) {
            $seo = $product->getSeoFor($t->getLanguage());
            $translations[$t->getLanguage()] = new ProductTranslationView(
                language: $t->getLanguage(),
                languageLabel: LanguageList::label($t->getLanguage()),
                title: $t->getTitle(),
                subtitle: $t->getSubtitle(),
                shortDescription: $t->getShortDescription(),
                longDescription: $t->getLongDescription(),
                marketingText: $t->getMarketingText(),
                webText: $t->getWebText(),
                translationStatus: $t->getTranslationStatus()->value,
                translationStatusLabel: $t->getTranslationStatus()->label(),
                translationStatusBadgeClass: $t->getTranslationStatus()->badgeClass(),
                slug: $seo?->getSlug(),
                seoTitle: $seo?->getSeoTitle(),
                seoDescription: $seo?->getSeoDescription(),
                seoKeywords: $seo?->getSeoKeywords(),
                hasTranslation: true,
                hasSeo: $seo !== null && $seo->getSlug() !== '',
            );
        }

        return new ProductTranslationTabView(
            translations: $translations,
            availableLanguages: LanguageList::availableFor($product->getTranslatedLanguages()),
        );
    }
}