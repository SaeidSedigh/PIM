<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\CustomClass;

use App\PIM\Domain\Entity\CustomClass\M_CustomFeature;
use App\PIM\Domain\Repository\I_CustomFeatureRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_CustomFeature>
 */
final class DoctrineCustomFeatureRepository extends ServiceEntityRepository implements I_CustomFeatureRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_CustomFeature::class);
    }

    public function findOneById(int $id): ?M_CustomFeature
    {
        return $this->find($id);
    }

    public function findByClass(int $classId): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('IDENTITY(f.customClass) = :cid')
            ->setParameter('cid', $classId)
            ->orderBy('f.sortOrder', 'ASC')
            ->addOrderBy('f.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneByClassAndCode(int $classId, string $code): ?M_CustomFeature
    {
        return $this->createQueryBuilder('f')
            ->andWhere('IDENTITY(f.customClass) = :cid')
            ->andWhere('f.code = :code')
            ->setParameter('cid', $classId)
            ->setParameter('code', strtoupper($code))
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function save(M_CustomFeature $feature): void
    {
        $em = $this->getEntityManager();
        $em->persist($feature);
        $em->flush();
    }

    public function remove(M_CustomFeature $feature): void
    {
        $em = $this->getEntityManager();
        $em->remove($feature);
        $em->flush();
    }
}