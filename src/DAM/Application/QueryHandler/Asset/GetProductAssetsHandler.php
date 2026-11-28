<?php

declare(strict_types=1);

namespace App\DAM\Application\QueryHandler\Asset;

use App\DAM\Application\DTO\Asset\AssetView;
use App\DAM\Application\Query\Asset\GetProductAssetsQuery;
use App\DAM\Domain\Entity\Asset\M_Asset;
use App\DAM\Domain\Entity\Asset\M_AssetTranslation;
use App\DAM\Domain\Repository\I_AssetRepository;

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
        $altMap = [];
        foreach ($a->getTranslations() as $t) {
            $altMap[$t->getLanguage()] = $t->getAltText() ?? '';
        }

        return new AssetView(
            id: (int) $a->getId(),
            productId: (int) ($a->getProduct()?->getId() ?? 0),
            type: $a->getType()->value,
            typeLabel: $a->getType()->label(),
            sourceType: $a->getSourceType()->value,
            sourceUrl: $a->getSourceUrl(),
            publicUrl: $a->getPublicUrl(),
            mimeType: $a->getMimeType(),
            widthPx: $a->getWidthPx(),
            heightPx: $a->getHeightPx(),
            sizeBytes: $a->getSizeBytes(),
            isPrimary: $a->isPrimary(),
            forInternalUse: $a->isForInternalUse(),
            sortOrder: $a->getSortOrder(),
            createdAt: $a->getCreatedAt()->format(\DATE_ATOM),
            altTextByLanguage: $altMap,
        );
    }
}