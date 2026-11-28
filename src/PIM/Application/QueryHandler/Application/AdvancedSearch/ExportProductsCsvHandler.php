<?php

declare(strict_types=1);

namespace App\PIM\Application\QueryHandler\Application\AdvancedSearch;

use App\PIM\Application\Query\Application\AdvancedSearch\ExportProductsCsvQuery;
use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Repository\I_ProductRepository;

/**
 * Yields CSV rows as an iterable so the caller can stream to php://output
 * without loading all products into memory.
 */
final readonly class ExportProductsCsvHandler
{
    public function __construct(private I_ProductRepository $products) {}

    /**
     * @return \Generator<int, array<int, mixed>>
     */
    public function __invoke(ExportProductsCsvQuery $query): \Generator
    {
        yield [
            'Code',
            'Title (EN)',
            'Slug (EN)',
            'Manufacturer',
            'Brand',
            'GTIN',
            'Type',
            'Kind',
            'Status',
            'Weight',
            'Weight UoM',
            'Width',
            'Height',
            'Depth',
            'Dimension UoM',
            'Categories',
            'Updated',
        ];

        $iterator = $this->products->iterateFiltered(
            statuses: $query->statuses,
            categoryIds: $query->categoryIds,
            manufacturerId: $query->manufacturerId,
            manufacturerName: $query->manufacturerName,
            brandId: $query->brandId,
            brandName: $query->brandName,
            search: $query->search,
            gtin: $query->gtin,
        );

        foreach ($iterator as $product) {
            /** @var M_Product $product */
            $en = $product->getTranslationFor('en');
            $seo = $product->getSeoFor('en');

            $catPaths = [];
            foreach ($product->getCategoryLinks() as $link) {
                $catPaths[] = $link->getCategory()->getCode();
            }

            yield [
                $product->getInternalProductCode(),
                $en?->getTitle() ?? '',
                $seo?->getSlug() ?? '',
                $product->getManufacturerName() ?? '',
                $product->getBrandName() ?? '',
                $product->getProductGtin() ?? '',
                $product->getProductType()->value,
                $product->getProductKind()->value,
                $product->getStatus()->value,
                $product->getProductWeight() ?? '',
                $product->getProductWeightUom() ?? '',
                $product->getProductWidth() ?? '',
                $product->getProductHeight() ?? '',
                $product->getProductDepth() ?? '',
                $product->getProductDimensionUom() ?? '',
                implode('|', $catPaths),
                $product->getUpdatedAt()->format('Y-m-d H:i:s'),
            ];
        }
    }
}