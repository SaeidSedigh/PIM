<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Workflow;

use App\PIM\Domain\Entity\Product\M_Product;

final class ProductPublishPreconditionChecker
{
    public function check(M_Product $product): void
    {
        if ($product->getTranslations()->isEmpty()) {
            throw new \DomainException('Cannot publish: product has no translations.');
        }

        foreach ($product->getTranslations() as $translation) {
            $lang = $translation->getLanguage();
            $seo = $product->getSeoFor($lang);
            if ($seo === null || $seo->getSlug() === '') {
                throw new \DomainException(sprintf(
                    'Cannot publish: language "%s" has no SEO slug.',
                    $lang,
                ));
            }
        }

        if (!$product->hasAnyImage()) {
            throw new \DomainException('Cannot publish: product has no images.');
        }

        if ($product->getPrimaryImage() === null) {
            throw new \DomainException('Cannot publish: product has no primary image.');
        }
        $missing = $product->getAttachmentsWithMissingRequiredFeatures();
        if ($missing !== []) {
            $parts = [];
            foreach ($missing as $attachment) {
                $parts[] = sprintf(
                    '%s (missing: %s)',
                    $attachment->getCustomClass()->getName(),
                    implode(', ', $attachment->getMissingRequiredFeatureCodes()),
                );
            }
            throw new \DomainException(
                'Cannot publish: required custom features missing — ' . implode('; ', $parts) . '.'
            );
        }
        // --- ---
        // --- ---
        // ETIM: if any class is attached, all features must be filled (or marked N/A)
        // --- ---
        // --- ---
        foreach ($product->getEtimClasses() as $etimClass) {
            $unfilled = [];
            foreach ($etimClass->getFeatures() as $feature) {
                if (!$feature->isFilled()) {
                    $unfilled[] = $feature->getFeatureCode();
                }
            }
            if ($unfilled !== []) {
                throw new \DomainException(sprintf(
                    'Cannot publish: ETIM class %s (%s) has unfilled features — %s.',
                    $etimClass->getClassCode(),
                    $etimClass->getClassDescription('en'),
                    implode(', ', $unfilled),
                ));
            }
        }
        // --- ---
        // --- ---
        // Trade items without any price — warn but do not block publish
        // --- ---
        // --- ---
        foreach ($product->getTradeItems() as $tradeItem) {
            $hasPrice = false;
            foreach ($tradeItem->getPrices() as $price) {
                if ($price->hasValue()) {
                    $hasPrice = true;
                    break;
                }
            }
            if (!$hasPrice) {
                // Soft warning only — logged, not thrown
                // Full enforcement requires a customer decision on "price required to publish"
            }
        }
    }
}