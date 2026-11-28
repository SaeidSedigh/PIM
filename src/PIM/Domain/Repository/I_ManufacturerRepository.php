<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\Manufacturer\M_Manufacturer;

interface I_ManufacturerRepository
{
    public function findOneById(int $id): ?M_Manufacturer;
    public function findOneByName(int $workstationId, string $name): ?M_Manufacturer;

    /** @return M_Manufacturer[] */
    public function findAllOrdered(bool $onlyActive = false): array;

    /** @return M_Manufacturer[] */
    public function findActiveOrdered(): array;

    public function save(M_Manufacturer $manufacturer): void;
}