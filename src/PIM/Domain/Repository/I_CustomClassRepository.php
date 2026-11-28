<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\CustomClass\M_CustomClassDefinition;

interface I_CustomClassRepository
{
    public function findOneById(int $id): ?M_CustomClassDefinition;
    public function findOneByCode(int $workstationId, string $code): ?M_CustomClassDefinition;

    /** @return M_CustomClassDefinition[] */
    public function findAllOrdered(bool $includeDeprecated = false): array;

    public function save(M_CustomClassDefinition $class): void;
    public function remove(M_CustomClassDefinition $class): void;
}