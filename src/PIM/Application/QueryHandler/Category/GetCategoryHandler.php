<?php

namespace App\PIM\Application\QueryHandler\Category;

use App\PIM\Application\DTO\Category\CategoryDetailView;
use App\PIM\Application\DTO\Category\CategoryTranslationView;
use App\PIM\Application\DTO\Category\CategoryView;
use App\PIM\Application\Query\Category\GetCategoryQuery;
use App\PIM\Domain\Entity\Category\M_Category;
use App\PIM\Domain\Repository\I_CategoryRepository;

final readonly class GetCategoryHandler
{
    public function __construct(private I_CategoryRepository $categories) {}

    public function __invoke(GetCategoryQuery $query): CategoryDetailView
    {
        $c = $this->categories->findOneById($query->categoryId)
            ?? throw new \DomainException('Category not found.');

        $translations = [];
        foreach ($c->getTranslations() as $t) {
            $translations[$t->getLanguage()] = new CategoryTranslationView(
                language: $t->getLanguage(),
                name: $t->getName(),
                slug: $t->getSlug(),
                description: $t->getDescription(),
                metaTitle: $t->getMetaTitle(),
                metaDescription: $t->getMetaDescription(),
            );
        }

        $primary = $c->getTranslationFor('en') ?? $c->getTranslations()->first();

        return new CategoryDetailView(
            category: new CategoryView(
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
            ),
            translations: $translations,
            childCount: count($this->categories->findChildrenOf((int) $c->getId())),
            descendantCount: count($this->categories->findDescendantsOf($c)),
        );
    }
}