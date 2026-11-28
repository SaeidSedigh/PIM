<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Enum\Product\E_ProductStatus;

interface I_ProductRepository
{

    public function iterateFiltered(
        array $statuses = [],
        array $categoryIds = [],
        ?int $manufacturerId = null,
        ?string $manufacturerName = null,
        ?int $brandId = null,
        ?string $brandName = null,
        ?string $search = null,
        ?string $gtin = null,
    ): iterable;

    public function findOneById(int $id): ?M_Product;
    public function findOneByCode(int $workstationId, string $internalCode): ?M_Product;

    /**
     * @param E_ProductStatus[] $statuses
     * @param int[] $categoryIds
     * @return M_Product[]
     */
    public function findAllFiltered(
        array $statuses = [],
        array $categoryIds = [],
        ?int $manufacturerId = null,
        ?int $brandId = null,
        ?string $search = null,
        int $limit = 100,
        int $offset = 0,
    ): array;

    public function save(M_Product $product): void;

    /**
     * Products eligible for the public API feed.
     * Status = PUBLISHED, not trashed, eager-loaded associations.
     *
     * @return M_Product[]
     */
    public function findPublishedForApi(
        ?\DateTimeImmutable $updatedSince,
        int $limit,
        int $offset,
    ): array;

    public function countPublishedForApi(?\DateTimeImmutable $updatedSince): int;

    /**
     * Single product for the API, by code, eager-loaded.
     */
    public function findPublishedByCodeForApi(string $code): ?M_Product;

}