<?php

declare(strict_types=1);

namespace App\PIM\Application\Service\Api;

use App\PIM\Application\DTO\Product\Api\CustomFeatureApiView;
use App\PIM\Application\DTO\Product\Api\CustomFeatureItemApiView;
use App\PIM\Application\DTO\Product\Api\EtimClassApiView;
use App\PIM\Application\DTO\Product\Api\EtimFeatureItemApiView;
use App\PIM\Application\DTO\Product\Api\ProductApiView;
use App\PIM\Application\DTO\Product\Api\TradeItemApiView;
use App\PIM\Application\DTO\Product\Api\TradeItemPriceApiView;
use App\PIM\Application\DTO\Product\Api\TradeItemVatApiView;
use App\PIM\Application\DTO\Product\Api\AssetApiView;
use App\PIM\Application\DTO\Product\Api\AssetTranslationApiView;

use App\DAM\Domain\Entity\Asset\M_Asset;
use App\PIM\Domain\Entity\CustomClass\M_CustomClassAttachment;
use App\PIM\Domain\Entity\CustomClass\M_CustomFeatureValue;
use App\PIM\Domain\Entity\Etim\M_EtimClass;
use App\PIM\Domain\Entity\Etim\M_EtimFeature;
use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Enum\Product\E_ProductKind;
use App\PIM\Domain\Enum\Product\E_ProductType;
use App\PIM\Domain\Entity\TradeItem\M_TradeItem;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class ProductApiViewFactory
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
    ) {}

    public function create(M_Product $product): ProductApiView
    {
        $tradeItems = array_map(
            fn (M_TradeItem $ti) => $this->buildTradeItem($ti),
            $product->getTradeItems()->toArray(),
        );

        // Primary price: cheapest EUR from the first trade item.
        // WooCommerce simple products need exactly one price.
        $primaryPrice = $this->findPrimaryPrice($product);

        $customFeatures = array_map(
            fn (M_CustomClassAttachment $a) => $this->buildCustomFeature($a),
            $product->getCustomClassAttachments()->toArray(),
        );

        $etim = array_map(
            fn (M_EtimClass $c) => $this->buildEtimClass($c),
            $product->getEtimClasses()->toArray(),
        );

        [$images, $videos] = $this->splitAssets($product);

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
            images: $images,
            videos: $videos,
            categories: $this->buildCategories($product),
            price: $primaryPrice,
            tradeItems: $tradeItems,
            customFeatures: $customFeatures,
            etim: $etim,
            wooAttributes: $this->buildWooAttributes($customFeatures, $etim),
            createdAt: $product->getCreatedAt()->format(\DATE_ATOM),
            updatedAt: $product->getUpdatedAt()->format(\DATE_ATOM),
        );
    }

    /* ────────────────────────────────────────────────────────────────
     * Product-level builders
     * ──────────────────────────────────────────────────────────────── */

    private function isDigital(M_Product $p): bool
    {
        return $p->getProductKind() === E_ProductKind::Licence
            || $p->getProductType() === E_ProductType::Virtual;
    }

    private function buildTranslations(M_Product $p): array
    {
        $out = [];
        foreach ($p->getTranslations() as $t) {
            $lang = $t->getLanguage();
            $seo = $p->getSeoFor($lang);
            $out[$lang] = [
                'title' => $t->getTitle(),
                'short_description' => $t->getShortDescription(),
                'long_description' => $t->getLongDescription(),
                'slug' => $seo?->getSlug(),
                'seo_title' => $seo?->getSeoTitle(),
                'seo_description' => $seo?->getSeoDescription(),
            ];
        }
        return $out;
    }

    /**
     * @return array{0: list<AssetApiView>, 1: list<AssetApiView>}
     */
    private function splitAssets(M_Product $p): array
    {
        $images = [];
        $videos = [];

        foreach ($p->getAssets() as $asset) {
            $url = $this->resolveAssetUrl($asset);
            if ($url === null) {
                continue;
            }

            $view = $this->buildAssetView($asset, $url);

            if (str_starts_with($view->mime_type, 'video/')) {
                $videos[] = $view;
            } else {
                $images[] = $view;
            }
        }

        usort(
            $images,
            static fn (AssetApiView $a, AssetApiView $b): int => $b->is_primary <=> $a->is_primary,
        );

        return [$images, $videos];
    }

    private function buildAssetView(M_Asset $asset, string $url): AssetApiView
    {
        $translations = [];
        foreach ($asset->getTranslations() as $t) {
            $code = $t->getLanguage();
            $translations[$code] = new AssetTranslationApiView(
                alt:         $t->getAltText(),
                title:       $t->getTitle(),
                description: $t->getDescription(),
            );
        }

        // Fallback alt: English first, then any non-empty alt across locales.
        $alt = $asset->getAltTextFor('en') ?? '';
        if ($alt === '') {
            foreach ($translations as $tr) {
                if ($tr->alt !== null && $tr->alt !== '') {
                    $alt = $tr->alt;
                    break;
                }
            }
        }

        return new AssetApiView(
            url:          $url,
            mime_type:    $asset->getMimeType() ?? '',
            alt:          $alt,
            width:        $asset->getWidthPx(),
            height:       $asset->getHeightPx(),
            type:         $asset->getType()->value,
            is_primary:   $asset->isPrimary(),
            translations: $translations,
        );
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
    private function buildCategories(M_Product $p): array
    {
        $out = [];
        foreach ($p->getCategoryLinks() as $link) {
            $cat = $link->getCategory();
            if ($cat === null) {
                continue;
            }
            $en = $cat->getTranslationFor('en');
            $out[] = [
                'code' => $cat->getCode(),
                'name' => $en?->getName() ?? $cat->getCode(),
                'is_primary' => $link->isPrimary(),
                'path' => $cat->getPath(),
            ];
        }
        // Primary category first, but keep the other categories
        usort(
            $out,
            static fn (array $a, array $b): int => $b['is_primary'] <=> $a['is_primary']
        );
        return $out;
    }

    /* ────────────────────────────────────────────────────────────────
     * Trade items
     * ──────────────────────────────────────────────────────────────── */

    private function buildTradeItem(M_TradeItem $ti): TradeItemApiView
    {
        $prices = [];
        foreach ($ti->getPrices() as $tp) {
            if (!$tp->hasValue()) {
                continue;
            }
            $prices[] = new TradeItemPriceApiView(
                priceListCode: $tp->getPriceList()->getCode(),
                currency: $tp->getPriceList()->getCurrency(),
                net: $tp->getNetPrice(),
                gross: $tp->getGrossPrice(),
                onRequest: $tp->isPriceOnRequest(),
            );
        }

        $vat = [];
        foreach ($ti->getVatRates() as $v) {
            $vat[] = new TradeItemVatApiView(
                countryCode: $v->getCountryCode(),
                rate: $v->getVatRate(),
                type: $v->getVatType()->value,
            );
        }

        $delivery = null;
        if ($ti->getDeliveryTimeMin() !== null || $ti->getDeliveryTimeMax() !== null) {
            $delivery = [
                'min' => $ti->getDeliveryTimeMin(),
                'max' => $ti->getDeliveryTimeMax(),
                'uom' => $ti->getDeliveryTimeUom()?->value,
            ];
        }

        return new TradeItemApiView(
            id: (int) $ti->getId(),
            code: $ti->getInternalCode(),
            title: $ti->getPrimaryTranslation()?->getTitle(),
            status: $ti->getStatus()->value,
            isOrderable: $ti->isCurrentlyOrderable(),
            gtin: $ti->getGtin(),
            deliveryTime: $delivery,
            prices: $prices,
            vat: $vat,
        );
    }

    private function findPrimaryPrice(M_Product $p): ?TradeItemPriceApiView
    {
        // Priority: EUR over other currencies, net over gross, published over draft
        $best = null;
        $bestScore = -1;

        foreach ($p->getTradeItems() as $ti) {
            if ($ti->getStatus()->value !== 'PUBLISHED') {
                continue;
            }
            foreach ($ti->getPrices() as $tp) {
                if (!$tp->hasValue()) {
                    continue;
                }
                $score = 0;
                if ($tp->getPriceList()->getCurrency() === 'EUR') $score += 100;
                if ($tp->getPriceList()->isDefault())               $score += 50;
                if ($tp->getNetPrice() !== null)                    $score += 10;

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $best = new TradeItemPriceApiView(
                        priceListCode: $tp->getPriceList()->getCode(),
                        currency: $tp->getPriceList()->getCurrency(),
                        net: $tp->getNetPrice(),
                        gross: $tp->getGrossPrice(),
                        onRequest: $tp->isPriceOnRequest(),
                    );
                }
            }
        }
        return $best;
    }

    /* ────────────────────────────────────────────────────────────────
     * Custom features
     * ──────────────────────────────────────────────────────────────── */

    private function buildCustomFeature(M_CustomClassAttachment $a): CustomFeatureApiView
    {
        $class = $a->getCustomClass();
        $items = [];

        foreach ($class->getFeatures() as $feature) {
            $value = $a->getValueFor($feature);
            $items[] = new CustomFeatureItemApiView(
                code: $feature->getCode(),
                label: $feature->getLabelFor('en'),
                type: $feature->getType()->value,
                unit: $feature->getUnitCode(),
                isRequired: $feature->isRequired(),
                isFilled: $value !== null && $value->isFilled(),
                isNotApplicable: $value?->isNotApplicable() ?? false,
                value: $value?->getValueForType($feature->getType()),
                display: $this->formatFeatureDisplay($feature, $value),
            );
        }

        return new CustomFeatureApiView(
            attachmentId: (int) $a->getId(),
            classCode: $class->getCode(),
            className: $class->getName(),
            classIsDeprecated: $class->isDeprecated(),
            features: $items,
        );
    }

    private function formatFeatureDisplay(\App\PIM\Domain\Entity\CustomClass\M_CustomFeature $f, ?M_CustomFeatureValue $v): string
    {
        if ($v === null || !$v->isFilled()) return '';
        if ($v->isNotApplicable()) return 'N/A';

        $t = $f->getType();

        if ($t === \App\PIM\Domain\Enum\CustomClass\E_CustomFeatureType::AlphaNumeric && $v->getCodedValue() !== null) {
            return $v->getCodedValue()->getLabelFor('en');
        }
        if ($t === \App\PIM\Domain\Enum\CustomClass\E_CustomFeatureType::MultiSelect) {
            $labels = [];
            foreach ($f->getValues() as $cv) {
                if (in_array((int) $cv->getId(), $v->getCodedValueIds(), true)) {
                    $labels[] = $cv->getLabelFor('en');
                }
            }
            return implode(', ', $labels);
        }

        $raw = $v->getValueForType($t);
        if ($t->isRange() && is_array($raw)) {
            return trim(($raw['min'] ?? '') . ' – ' . ($raw['max'] ?? ''));
        }
        if ($t->isBoolean()) {
            return $raw === true ? 'Yes' : ($raw === false ? 'No' : '');
        }
        $display = (string) $raw;
        return $f->getUnitCode() !== null ? $display . ' ' . $f->getUnitCode() : $display;
    }

    /* ────────────────────────────────────────────────────────────────
     * ETIM
     * ──────────────────────────────────────────────────────────────── */

    private function buildEtimClass(M_EtimClass $c): EtimClassApiView
    {
        $features = [];
        foreach ($c->getFeatures() as $f) {
            $features[] = new EtimFeatureItemApiView(
                code: $f->getFeatureCode(),
                description: $f->getFeatureDescription('en'),
                type: $f->getFeatureType()->value,
                unit: $f->getUnitCode(),
                isFilled: $f->isFilled(),
                isNotApplicable: $f->isNotApplicable(),
                value: $f->getValueForType(),
                display: $this->formatEtimDisplay($f),
            );
        }

        return new EtimClassApiView(
            classCode: $c->getClassCode(),
            classDescription: $c->getClassDescription('en'),
            groupCode: $c->getGroupCode(),
            groupDescription: $c->getGroupDescription('en'),
            release: $c->getRelease(),
            classVersion: $c->getClassVersion(),
            features: $features,
        );
    }

    private function formatEtimDisplay(M_EtimFeature $f): string
    {
        if (!$f->isFilled()) return '';
        if ($f->isNotApplicable()) return 'N/A';
        $t = $f->getFeatureType();
        $v = $f->getValueForType();
        if ($t->isRange() && is_array($v)) {
            return trim(($v['min'] ?? '') . ' – ' . ($v['max'] ?? ''));
        }
        if ($t === \App\PIM\Domain\Etim\Enum\E_EtimFeatureType::MultiSelect && is_array($v)) {
            return implode(', ', $v);
        }
        if ($t->isBoolean()) {
            return $v === true ? 'Yes' : ($v === false ? 'No' : '');
        }
        $display = (string) $v;
        return $f->getUnitCode() !== null ? $display . ' ' . $f->getUnitCode() : $display;
    }

    /* ────────────────────────────────────────────────────────────────
     * WooCommerce flat attributes
     * ──────────────────────────────────────────────────────────────── */

    /**
     * Flatten custom features + ETIM features into a slug => list<string> map
     * that WooCommerce can consume directly via AnySync's attribute mapper.
     *
     * Slug rules:
     *   - lowercase the code
     *   - replace underscores with hyphens
     *   - strip anything not a-z0-9-
     * This matches WooCommerce's pa_* taxonomy naming convention.
     *
     * @param CustomFeatureApiView[] $customFeatures
     * @param EtimClassApiView[] $etim
     * @return array<string, list<string>>
     */
    private function buildWooAttributes(array $customFeatures, array $etim): array
    {
        $attrs = [];

        // Custom features first (visible attributes on product page)
        foreach ($customFeatures as $group) {
            foreach ($group->features as $f) {
                if (!$f->isFilled || $f->display === '') continue;
                $slug = $this->slugify($f->code);
                $attrs[$slug] ??= [];
                $attrs[$slug][] = $f->display;
            }
        }

        // ETIM next (usually B2B hidden, but available for filter plugins)
        foreach ($etim as $class) {
            foreach ($class->features as $f) {
                if (!$f->isFilled || $f->display === '') continue;
                $slug = 'etim-' . $this->slugify($f->code);
                $attrs[$slug] ??= [];
                $attrs[$slug][] = $f->display;
            }
        }

        // De-duplicate values
        return array_map(
            static fn (array $values) => array_values(array_unique($values)),
            $attrs,
        );
    }

    private function slugify(string $text): string
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[^a-z0-9\-]+/', '-', $text) ?? '';
        return trim($text, '-');
    }
}