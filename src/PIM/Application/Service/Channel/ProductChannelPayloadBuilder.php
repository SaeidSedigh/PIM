<?php

declare(strict_types=1);

namespace App\PIM\Application\Service\Channel;

use App\PIM\Domain\Entity\Channel\M_Channel;
use App\PIM\Domain\Entity\Product\M_Product;

final class ProductChannelPayloadBuilder
{
    public function build(M_Product $product, M_Channel $channel): array
    {
        $translations = [];
        foreach ($product->getTranslations() as $t) {
            $seo = $product->getSeoFor($t->getLanguage());
            $translations[$t->getLanguage()] = [
                'title' => $t->getTitle(),
                'subtitle' => $t->getSubtitle(),
                'short_description' => $t->getShortDescription(),
                'long_description' => $t->getLongDescription(),
                'slug' => $seo?->getSlug(),
                'seo_title' => $seo?->getSeoTitle(),
                'seo_description' => $seo?->getSeoDescription(),
            ];
        }

        $categories = [];
        foreach ($product->getCategoryLinks() as $link) {
            $categories[] = [
                'code' => $link->getCategory()->getCode(),
                'is_primary' => $link->isPrimary(),
            ];
        }
        
        $media = [];
        foreach ($product->getImageAssets() as $asset) {
            $media[] = [
                'url' => $asset->getSourceUrl(),
                'is_primary' => $asset->isPrimary(),
                'alt' => $asset->getAltTextFor('en'),
            ];
        }
        #throw new \DomainException("CHANGED WORLD!!!!!!");
        $tradeItems = [];
        foreach ($product->getTradeItems() as $ti) {
            $prices = [];
            foreach ($ti->getPrices() as $p) {
                $prices[] = [
                    'price_list' => $p->getPriceList()->getCode(),
                    'currency' => $p->getPriceList()->getCurrency(),
                    'net' => $p->getNetPrice(),
                    'gross' => $p->getGrossPrice(),
                    'on_request' => $p->isPriceOnRequest(),
                ];
            }
            $tradeItems[] = [
                'code' => $ti->getInternalCode(),
                'gtin' => $ti->getGtin(),
                'status' => $ti->getStatus()->value,
                'is_orderable' => $ti->isCurrentlyOrderable(),
                'prices' => $prices,
            ];
        }
        
        return [
            'schema_version' => '1.0',
            'channel' => $channel->getCode(),
            'channel_type' => $channel->getType()->value,
            'code' => $product->getInternalProductCode(),
            'gtin' => $product->getProductGtin(),
            'type' => $product->getProductType()->value,
            'kind' => $product->getProductKind()->value,
            'manufacturer' => $product->getManufacturerName(),
            'brand' => $product->getBrandName(),
            'status' => $product->getStatus()->value,
            'translations' => $translations,
            'categories' => $categories,
            'media' => $media,
            'trade_items' => $tradeItems,
            'published_at' => (new \DateTimeImmutable())->format(\DATE_ATOM),
        ];
    }
}