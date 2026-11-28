<?php

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\Etim\M_EtimFeature;

interface I_EtimFeatureRepository
{
    public function findOneById(int $id): ?M_EtimFeature;

    /** @return M_EtimFeature[] */
    public function findAllForClass(int $etimClassId): array;

    public function findOneByClassAndCode(int $etimClassId, string $featureCode): ?M_EtimFeature;

    public function save(M_EtimFeature $feature): void;
    public function remove(M_EtimFeature $feature): void;
}