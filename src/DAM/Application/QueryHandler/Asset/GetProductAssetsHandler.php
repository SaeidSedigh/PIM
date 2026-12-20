<?php

declare(strict_types=1);

namespace App\DAM\Application\QueryHandler\Asset;

use App\DAM\Application\DTO\Asset\AssetTranslationView;
use App\DAM\Application\DTO\Asset\AssetView;
use App\DAM\Application\Query\Asset\GetProductAssetsQuery;
use App\DAM\Domain\Entity\Asset\M_Asset;
use App\DAM\Domain\Repository\I_AssetRepository;
use App\PIM\Domain\Entity\Product\Language\LanguageList;

final readonly class GetProductAssetsHandler
{
    public function __construct(private I_AssetRepository $assets) {}

    /** @return AssetView[] */
    public function __invoke(GetProductAssetsQuery $query): array
    {
        $items = $this->assets->findAllForProduct($query->productId);

        return array_map(fn (M_Asset $a) => $this->toView($a), $items);
    }

    private function toView(M_Asset $a): AssetView
    {
        $translations = [];

        foreach ($a->getTranslations() as $t) {
            $code = $t->getLanguage();
            $translations[$code] = new AssetTranslationView(
                language:      $code,
                languageLabel: LanguageList::COMMON[$code] ?? strtoupper($code),
                altText:       $t->getAltText(),
                title:         $t->getTitle(),
                description:   $t->getDescription(),
            );
        }

        // Deterministic order: known COMMON languages first, then extras
        // appended alphabetically.
        $ordered  = [];
        $seen     = [];
        foreach (array_keys(LanguageList::COMMON) as $code) {
            if (isset($translations[$code])) {
                $ordered[] = $code;
                $seen[$code] = true;
            }
        }
        $extra = array_diff_key($translations, $seen);
        ksort($extra);
        foreach (array_keys($extra) as $code) {
            $ordered[] = $code;
        }

        // Rebuild map in deterministic order so `for code, tr in a.translations`
        // renders in a stable sequence.
        $sorted = [];
        foreach ($ordered as $code) {
            $sorted[$code] = $translations[$code];
        }

        return new AssetView(
            id:                    (int) $a->getId(),
            productId:             (int) ($a->getProduct()?->getId() ?? 0),
            type:                  $a->getType()->value,
            typeLabel:             $a->getType()->label(),
            sourceType:            $a->getSourceType()->value,
            sourceUrl:             $a->getSourceUrl(),
            publicUrl:             $a->getPublicUrl(),
            mimeType:              $a->getMimeType(),
            widthPx:               $a->getWidthPx(),
            heightPx:              $a->getHeightPx(),
            sizeBytes:             $a->getSizeBytes(),
            isPrimary:             $a->isPrimary(),
            forInternalUse:        $a->isForInternalUse(),
            sortOrder:             $a->getSortOrder(),
            createdAt:             $a->getCreatedAt()->format(\DATE_ATOM),
            translations:          $sorted,
            translatedLanguages:   $ordered,
        );
    }
}