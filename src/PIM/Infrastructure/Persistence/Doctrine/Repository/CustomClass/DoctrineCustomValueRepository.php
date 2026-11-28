<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\CustomClass;

use App\PIM\Domain\Entity\CustomClass\M_CustomValue;
use App\PIM\Domain\Repository\I_CustomValueRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_CustomValue>
 */
final class DoctrineCustomValueRepository extends ServiceEntityRepository implements I_CustomValueRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_CustomValue::class);
    }

    public function findOneById(int $id): ?M_CustomValue
    {
        return $this->find($id);
    }

    public function findByFeature(int $featureId): array
    {
        return $this->createQueryBuilder('v')
            ->andWhere('IDENTITY(v.feature) = :fid')
            ->setParameter('fid', $featureId)
            ->orderBy('v.sortOrder', 'ASC')
            ->addOrderBy('v.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function save(M_CustomValue $value): void
    {
        $em = $this->getEntityManager();
        $em->persist($value);
        $em->flush();
    }

    public function remove(M_CustomValue $value): void
    {
        $em = $this->getEntityManager();
        $em->remove($value);
        $em->flush();
    }
}