<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\Category\M_Category;

interface I_CategoryRepository
{
    public function findOneById(int $id): ?M_Category;
    public function findOneByCode(int $workstationId, string $code): ?M_Category;

    /** @return M_Category[] ordered by path so parents appear before children */
    public function findAllOrdered(): array;

    /** @return M_Category[] direct children of a parent (or roots if null) */
    public function findChildrenOf(?int $parentId): array;

    /** @return M_Category[] every descendant of a category, excluding itself */
    public function findDescendantsOf(M_Category $category): array;

    /** @return M_Category[] every category whose path starts with $prefix */
    public function findByPathPrefix(string $prefix, ?int $excludeId = null): array;

    public function isSlugTaken(int $workstationId, string $language, string $slug, ?int $exceptCategoryId = null): bool;

    public function save(M_Category $category): void;

    public function remove(M_Category $category): void;
}