<?php

declare(strict_types=1);

namespace App\PIM\Application\QueryHandler\Product;

use App\PIM\Application\DTO\Product\ProductApiListMeta;
use App\PIM\Application\DTO\Product\ProductApiListResult;
use App\PIM\Application\Query\Product\ListPublishedProductsForApiQuery;
use App\PIM\Application\Service\Api\ProductApiViewFactory;
use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Repository\I_ProductRepository;

final readonly class ListPublishedProductsForApiHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private ProductApiViewFactory $factory,
    ) {}

    public function __invoke(ListPublishedProductsForApiQuery $query): ProductApiListResult
    {
        $offset = ($query->page - 1) * $query->perPage;

        $items = $this->products->findPublishedForApi(
            $query->updatedSince,
            $query->perPage,
            $offset,
        );
        $total = $this->products->countPublishedForApi($query->updatedSince);

        $views = array_map(
            fn (M_Product $p) => $this->factory->create($p),
            $items,
        );

        return new ProductApiListResult(
            items: $views,
            meta: new ProductApiListMeta(
                total: $total,
                page: $query->page,
                perPage: $query->perPage,
                hasMore: ($offset + count($items)) < $total,
                updatedSince: $query->updatedSince?->format(\DATE_ATOM),
            ),
        );
    }
}