<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\Pricing\M_PriceList;

interface I_PriceListRepository
{
    public function findOneById(int $id): ?M_PriceList;
    public function findOneByCode(int $workstationId, string $code): ?M_PriceList;

    /** @return M_PriceList[] */
    public function findAllOrdered(bool $onlyActive = false): array;

    /** The workstation's default price list (or null). */
    public function findDefault(): ?M_PriceList;

    /**
     * Set this price list as the default for the workstation, unsetting any other.
     * Idempotent.
     */
    public function makeDefault(M_PriceList $list): void;

    public function save(M_PriceList $list): void;
    public function remove(M_PriceList $list): void;
}