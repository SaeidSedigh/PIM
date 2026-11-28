<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\CustomClass\M_CustomValue;

interface I_CustomValueRepository
{
    public function findOneById(int $id): ?M_CustomValue;

    /** @return M_CustomValue[] */
    public function findByFeature(int $featureId): array;

    public function save(M_CustomValue $value): void;
    public function remove(M_CustomValue $value): void;
}