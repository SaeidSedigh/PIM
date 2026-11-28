<?php

namespace App\PIM\Application\QueryHandler\Product;

use App\PIM\Application\DTO\Product\ProductListItemView;
use App\PIM\Application\Query\Product\ListProductsQuery;
use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Repository\I_ProductRepository;

final readonly class ListProductsHandler
{
    public function __construct(private I_ProductRepository $products) {}

    /** @return ProductListItemView[] */
    public function __invoke(ListProductsQuery $query): array
    {
        $items = $this->products->findAllFiltered(
            statuses: $query->statuses,
            categoryIds: $query->categoryIds,
            manufacturerId: $query->manufacturerId,
            brandId: $query->brandId,
            search: $query->search,
            limit: $query->limit,
            offset: $query->offset,
        );

        return array_map(
            fn (M_Product $p) => new ProductListItemView(
                id: (int) $p->getId(),
                code: $p->getInternalProductCode(),
                status: $p->getStatus()->value,
                statusLabel: $p->getStatus()->label(),
                statusBadgeClass: $p->getStatus()->badgeClass(),
                manufacturerName: $p->getManufacturerName(),
                brandName: $p->getBrandName(),
                gtin: $p->getProductGtin(),
                version: $p->getVersion(),
                updatedAt: $p->getUpdatedAt()->format(\DATE_ATOM),
                title: $p->getDisplayTitle(),
                primaryImageUrl: $p->getPrimaryImage()?->getSourceUrl(),
            ),
            $items,
        );
    }
}