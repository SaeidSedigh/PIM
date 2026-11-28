<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Workstation\Entity\M_Workstation;
use App\Domain\Workstation\Repository\I_WorkstationRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_Workstation>
 */
final class DoctrineWorkstationRepository extends ServiceEntityRepository implements I_WorkstationRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_Workstation::class);
    }

    public function findOneById(int $id): ?M_Workstation
    {
        return $this->find($id);
    }

    public function findAllOrdered(): array
    {
        return $this->findBy([], ['name' => 'ASC']);
    }

    public function findAllActive(): array
    {
        return $this->findBy(['isActive' => true], ['name' => 'ASC']);
    }

    public function findAccessibleForUser(?int $M_WorkstationId): array
    {
        if ($M_WorkstationId === null) {
            return $this->findAllOrdered();
        }
        return $this->findBy(['id' => $M_WorkstationId], ['name' => 'ASC']);
    }

    public function save(M_Workstation $M_Workstation): void
    {
        $em = $this->getEntityManager();
        $em->persist($M_Workstation);
        $em->flush();
    }

    public function remove(M_Workstation $M_Workstation): void
    {
        $em = $this->getEntityManager();
        $em->remove($M_Workstation);
        $em->flush();
    }
}