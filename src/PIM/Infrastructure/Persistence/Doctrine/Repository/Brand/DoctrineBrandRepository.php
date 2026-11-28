<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\Brand;

use App\PIM\Domain\Entity\Brand\M_Brand;
use App\PIM\Domain\Repository\I_BrandRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_Brand>
 */
final class DoctrineBrandRepository extends ServiceEntityRepository implements I_BrandRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_Brand::class);
    }

    public function findOneById(int $id): ?M_Brand
    {
        return $this->find($id);
    }

    public function findOneByName(int $workstationId, string $name): ?M_Brand
    {
        return $this->createQueryBuilder('b')
            ->andWhere('LOWER(b.name) = :name')
            ->andWhere('IDENTITY(b.owningWorkstation) = :ws')
            ->setParameter('name', mb_strtolower($name))
            ->setParameter('ws', $workstationId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllOrdered(?int $manufacturerId = null, bool $onlyActive = false): array
    {
        $qb = $this->createQueryBuilder('b')
            ->leftJoin('b.manufacturer', 'm')->addSelect('m')
            ->orderBy('b.name', 'ASC');

        if ($manufacturerId !== null) {
            $qb->andWhere('IDENTITY(b.manufacturer) = :mid')->setParameter('mid', $manufacturerId);
        }
        if ($onlyActive) {
            $qb->andWhere('b.isActive = :t')->setParameter('t', true);
        }

        return $qb->getQuery()->getResult();
    }

    public function findActiveForManufacturer(int $manufacturerId): array
    {
        return $this->findAllOrdered($manufacturerId, true);
    }

    public function countForManufacturer(int $manufacturerId): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->andWhere('IDENTITY(b.manufacturer) = :mid')
            ->setParameter('mid', $manufacturerId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function save(M_Brand $brand): void
    {
        $em = $this->getEntityManager();
        $em->persist($brand);
        $em->flush();
    }
}