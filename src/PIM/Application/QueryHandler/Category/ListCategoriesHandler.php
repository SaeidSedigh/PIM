<?php

namespace App\PIM\Application\QueryHandler\Category;


use App\PIM\Application\DTO\Category\CategoryView;
use App\PIM\Application\Query\Category\ListCategoriesQuery;
use App\PIM\Domain\Entity\Category\M_Category;
use App\PIM\Domain\Repository\I_CategoryRepository;

final readonly class ListCategoriesHandler
{
    public function __construct(private I_CategoryRepository $categories) {}

    /** @return CategoryView[] */
    public function __invoke(ListCategoriesQuery $query): array
    {
        $items = array_filter(
            $this->categories->findAllOrdered(),
            fn (M_Category $c) => !$query->onlyActive || $c->isActive(),
        );

        return array_map(fn (M_Category $c) => $this->toView($c), $items);
    }

    private function toView(M_Category $c): CategoryView
    {
        $primary = $c->getTranslationFor('en') ?? $c->getTranslations()->first();
        return new CategoryView(
            id: (int) $c->getId(),
            workstationId: (int) $c->getOwningWorkstation()->getId(),
            parentId: $c->getParent()?->getId(),
            code: $c->getCode(),
            path: $c->getPath(),
            depth: $c->getDepth(),
            sortOrder: $c->getSortOrder(),
            isActive: $c->isActive(),
            name: $primary?->getName() ?? '(no translation)',
            slug: $primary?->getSlug() ?? '',
            createdAt: $c->getCreatedAt()->format(\DATE_ATOM),
        );
    }
}