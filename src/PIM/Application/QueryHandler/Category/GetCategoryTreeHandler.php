<?php

namespace App\PIM\Application\QueryHandler\Category;

use App\PIM\Application\DTO\Category\CategoryTreeNode;
use App\PIM\Application\DTO\Category\CategoryView;
use App\PIM\Application\Query\Category\GetCategoryTreeQuery;
use App\PIM\Domain\Entity\Category\M_Category;
use App\PIM\Domain\Repository\I_CategoryRepository;

final readonly class GetCategoryTreeHandler
{
    public function __construct(private I_CategoryRepository $categories) {}

    /** @return CategoryTreeNode[] */
    public function __invoke(GetCategoryTreeQuery $query): array
    {
        $all = $this->categories->findAllOrdered();
        if ($query->onlyActive) {
            $all = array_filter($all, fn (M_Category $c) => $c->isActive());
        }

        // Map ids to raw nodes
        $nodes = [];
        foreach ($all as $c) {
            $nodes[(int) $c->getId()] = ['category' => $c, 'children' => []];
        }

        // Attach children
        $roots = [];
        foreach ($nodes as $id => &$node) {
            $parentId = $node['category']->getParent()?->getId();
            if ($parentId === null || !isset($nodes[$parentId])) {
                $roots[] = &$node;
            } else {
                $nodes[$parentId]['children'][] = &$node;
            }
        }
        unset($node);

        // Convert to DTOs
        $toDto = function (array $node) use (&$toDto): CategoryTreeNode {
            $children = array_map($toDto, $node['children']);
            usort($children, fn (CategoryTreeNode $a, CategoryTreeNode $b) =>
                $a->category->sortOrder <=> $b->category->sortOrder
            );
            return new CategoryTreeNode(
                category: $this->toView($node['category']),
                children: $children,
            );
        };

        $result = array_map($toDto, $roots);
        usort($result, fn (CategoryTreeNode $a, CategoryTreeNode $b) =>
            $a->category->sortOrder <=> $b->category->sortOrder
        );

        return $result;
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