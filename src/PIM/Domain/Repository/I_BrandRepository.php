<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\Brand\M_Brand;

interface I_BrandRepository
{
    public function findOneById(int $id): ?M_Brand;
    public function findOneByName(int $workstationId, string $name): ?M_Brand;

    /** @return M_Brand[] */
    public function findAllOrdered(?int $manufacturerId = null, bool $onlyActive = false): array;

    /** @return M_Brand[] */
    public function findActiveForManufacturer(int $manufacturerId): array;

    public function countForManufacturer(int $manufacturerId): int;

    public function save(M_Brand $brand): void;
}