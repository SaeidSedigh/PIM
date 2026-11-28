<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\Etim\M_EtimClass;

interface I_EtimClassRepository
{
    public function findOneById(int $id): ?M_EtimClass;
    public function findOneForProductAndClass(int $productId, string $classCode): ?M_EtimClass;

    /** @return M_EtimClass[] */
    public function findAllForProduct(int $productId): array;

    public function countForProduct(int $productId): int;

    public function save(M_EtimClass $class): void;
    public function remove(M_EtimClass $class): void;
}