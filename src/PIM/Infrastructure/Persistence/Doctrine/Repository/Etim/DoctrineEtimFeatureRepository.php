<?php

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\Etim;

use App\PIM\Domain\Entity\Etim\M_EtimFeature;
use App\PIM\Domain\Repository\I_EtimFeatureRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_EtimFeature>
 */
final class DoctrineEtimFeatureRepository extends ServiceEntityRepository implements I_EtimFeatureRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, M_EtimFeature::class); }

    public function findOneById(int $id): ?M_EtimFeature { return $this->find($id); }

    public function findAllForClass(int $etimClassId): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('IDENTITY(f.etimClass) = :eid')
            ->setParameter('eid', $etimClassId)
            ->orderBy('f.sortOrder', 'ASC')
            ->addOrderBy('f.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneByClassAndCode(int $etimClassId, string $featureCode): ?M_EtimFeature
    {
        return $this->createQueryBuilder('f')
            ->andWhere('IDENTITY(f.etimClass) = :eid')
            ->andWhere('f.featureCode = :fc')
            ->setParameter('eid', $etimClassId)
            ->setParameter('fc', strtoupper($featureCode))
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function save(M_EtimFeature $feature): void
    {
        $em = $this->getEntityManager();
        $em->persist($feature);
        $em->flush();
    }

    public function remove(M_EtimFeature $feature): void
    {
        $em = $this->getEntityManager();
        $em->remove($feature);
        $em->flush();
    }
}