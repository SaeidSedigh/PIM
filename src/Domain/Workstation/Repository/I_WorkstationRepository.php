<?php

declare(strict_types=1);

namespace App\Domain\Workstation\Repository;

use App\Domain\Workstation\Entity\M_Workstation;

interface I_WorkstationRepository
{
    public function findOneById(int $id): ?M_Workstation;

    /** @return Workstation[] */
    public function findAllOrdered(): array;

    /** @return Workstation[] */
    public function findAllActive(): array;

    /** @return Workstation[] the given user can see (own + all for God) */
    public function findAccessibleForUser(?int $workstationId): array;

    public function save(M_Workstation $workstation): void;
    public function remove(M_Workstation $workstation): void;
}