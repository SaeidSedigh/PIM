<?php

declare(strict_types=1);

namespace App\PIM\Application\QueryHandler\Product;

use App\PIM\Application\DTO\Product\ProductApiListMeta;
use App\PIM\Application\DTO\Product\ProductApiListResult;
use App\PIM\Application\Query\Product\ListPublishedProductsForApiQuery;
use App\PIM\Application\Service\Api\ProductApiViewFactory;
use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Repository\I_ProductRepository;
use App\PIM\Domain\Repository\I_CategoryRepository;
use App\PIM\Application\Query\Category\ListCategoriesQuery;
use App\PIM\Application\QueryHandler\Category\ListCategoriesHandler;

final readonly class ListPublishedProductsForApiHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private I_CategoryRepository $categories,
        private ProductApiViewFactory $factory,
        private readonly ListCategoriesHandler $listCategoriesHandler,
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
                allCategories: $this->buildAllCategoriesByLocale(),
            ),
        );
    }
    /**
     * @return array<string, list<array{
     *     code: string,
     *     name: string,
     *     path: string,
     *     isActive: bool
     * }>>
     */
    private function buildAllCategoriesByLocale(): array
    {
        /** @var \App\PIM\Domain\Entity\Category\M_Category[] $categories */
        $categories = $this->categories->findAllOrdered();

        // 1. Collect locales from the categories' own translation rows.
        $localeSet = [];
        foreach ($categories as $category) {
            foreach ($category->getTranslations() as $translation) {
                $locale = $translation->getLanguage();
                if ($locale !== null && $locale !== '') {
                    $localeSet[$locale] = true;
                }
            }
        }

        $locales = array_keys($localeSet);
        sort($locales);

        // 2. One bucket per locale. Category is included ONLY if it has an
        //    explicit translation row for that locale. No fallback to 'en',
        //    no fallback to code across locales.
        $byLocale = [];

        foreach ($locales as $locale) {
            $list = [];

            foreach ($categories as $category) {
                $tr = $category->getTranslationFor($locale);
                if ($tr === null) {
                    continue; // not translated into this locale → skip
                }

                $list[] = [
                    'code'     => $category->getCode(),
                    'name'     => $tr->getName() ?? $category->getCode(),
                    'path'     => $category->getPath(),
                    'isActive' => $category->isActive(),
                ];
            }

            if ($list === []) {
                continue;
            }

            usort($list, static fn (array $a, array $b): int => $a['path'] <=> $b['path']);
            $byLocale[$locale] = $list;
        }

        return $byLocale;
    }
}