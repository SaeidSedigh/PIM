<?php

declare(strict_types=1);

namespace App\PIM\Application\Service\Api;

use App\PIM\Application\DTO\Product\ProductApiView;
use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Enum\Product\E_ProductKind;
use App\PIM\Domain\Enum\Product\E_ProductType;
use App\DAM\Domain\Entity\Asset\M_Asset;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class ProductApiViewFactory
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
    ) {}

    public function create(M_Product $product): ProductApiView
    {
        return new ProductApiView(
            id: (int) $product->getId(),
            code: $product->getInternalProductCode(),
            status: $product->getStatus()->value,
            type: $product->getProductType()->value,
            kind: $product->getProductKind()->value,
            isDigital: $this->isDigital($product),
            gtin: $product->getProductGtin(),
            manufacturer: $product->getManufacturerName(),
            brand: $product->getBrandName(),
            translations: $this->buildTranslations($product),
            images: $this->buildImages($product),
            price: $this->buildPrice($product),
            categories: $this->buildCategories($product),
            createdAt: $product->getCreatedAt()->format(\DATE_ATOM),
            updatedAt: $product->getUpdatedAt()->format(\DATE_ATOM),
        );
    }

    private function isDigital(M_Product $product): bool
    {
        return $product->getProductKind() === E_ProductKind::Licence
            || $product->getProductType() === E_ProductType::Virtual;
    }

    private function buildTranslations(M_Product $product): array
    {
        $translations = [];
        foreach ($product->getTranslations() as $t) {
            $lang = $t->getLanguage();
            $seo = $product->getSeoFor($lang);
            $translations[$lang] = [
                'title' => $t->getTitle(),
                'short_description' => $t->getShortDescription(),
                'long_description' => $t->getLongDescription(),
                'slug' => $seo?->getSlug(),
                'seo_title' => $seo?->getSeoTitle(),
                'seo_description' => $seo?->getSeoDescription(),
            ];
        }
        return $translations;
    }

    private function buildImages(M_Product $product): array
    {
        $images = [];
        foreach ($product->getImageAssets() as $asset) {
            $url = $this->resolveAssetUrl($asset);
            if ($url === null) {
                continue;
            }
            $images[] = [
                'url' => $url,
                'is_primary' => $asset->isPrimary(),
                'alt' => $asset->getAltTextFor('en'),
            ];
        }
        // Primary image first — WooCommerce uses images[0] as featured image.
        usort($images, static fn (array $a, array $b) => $b['is_primary'] <=> $a['is_primary']);
        return $images;
    }

    private function resolveAssetUrl(M_Asset $asset): ?string
    {
        if ($asset->getStorageKey() !== null) {
            return $this->urlGenerator->generate(
                'media_serve',
                ['path' => $asset->getStorageKey()],
                UrlGeneratorInterface::ABSOLUTE_URL,
            );
        }
        return $asset->getSourceUrl();
    }

    private function buildPrice(M_Product $product): ?array
    {
        foreach ($product->getTradeItems() as $ti) {
            foreach ($ti->getPrices() as $tp) {
                if ($tp->hasValue()) {
                    return [
                        'amount' => $tp->getNetPrice() ?? $tp->getGrossPrice() ?? '0',
                        'currency' => $tp->getPriceList()->getCurrency(),
                        'on_request' => $tp->isPriceOnRequest(),
                    ];
                }
            }
        }
        return null;
    }

    private function buildCategories(M_Product $product): array
    {
        $categories = [];
        foreach ($product->getCategoryLinks() as $link) {
            $cat = $link->getCategory();
            $en = $cat->getTranslationFor('en');
            $categories[] = [
                'code' => $cat->getCode(),
                'name' => $en?->getName() ?? $cat->getCode(),
                'is_primary' => $link->isPrimary(),
            ];
        }
        return $categories;
    }
}