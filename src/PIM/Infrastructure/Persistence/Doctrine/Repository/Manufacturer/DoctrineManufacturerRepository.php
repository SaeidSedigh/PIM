<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\Manufacturer;

use App\PIM\Domain\Entity\Manufacturer\M_Manufacturer;
use App\PIM\Domain\Repository\I_ManufacturerRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_Manufacturer>
 */
final class DoctrineManufacturerRepository extends ServiceEntityRepository implements I_ManufacturerRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_Manufacturer::class);
    }

    public function findOneById(int $id): ?M_Manufacturer
    {
        return $this->find($id);
    }

    public function findOneByName(int $workstationId, string $name): ?M_Manufacturer
    {
        return $this->createQueryBuilder('m')
            ->andWhere('LOWER(m.name) = :name')
            ->andWhere('IDENTITY(m.owningWorkstation) = :ws')
            ->setParameter('name', mb_strtolower($name))
            ->setParameter('ws', $workstationId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllOrdered(bool $onlyActive = false): array
    {
        $qb = $this->createQueryBuilder('m')->orderBy('m.name', 'ASC');
        if ($onlyActive) {
            $qb->andWhere('m.isActive = :t')->setParameter('t', true);
        }
        return $qb->getQuery()->getResult();
    }

    public function findActiveOrdered(): array
    {
        return $this->findAllOrdered(true);
    }

    public function save(M_Manufacturer $manufacturer): void
    {
        $em = $this->getEntityManager();
        $em->persist($manufacturer);
        $em->flush();
    }
}