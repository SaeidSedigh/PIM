<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\CustomClass\M_CustomFeature;

interface I_CustomFeatureRepository
{
    public function findOneById(int $id): ?M_CustomFeature;

    /** @return M_CustomFeature[] */
    public function findByClass(int $classId): array;

    public function findOneByClassAndCode(int $classId, string $code): ?M_CustomFeature;

    public function save(M_CustomFeature $feature): void;
    public function remove(M_CustomFeature $feature): void;
}