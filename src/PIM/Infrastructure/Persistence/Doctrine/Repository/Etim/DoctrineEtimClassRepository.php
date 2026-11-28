<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\Etim;

use App\PIM\Domain\Entity\Etim\M_EtimClass;
use App\PIM\Domain\Repository\I_EtimClassRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_EtimClass>
 */
final class DoctrineEtimClassRepository extends ServiceEntityRepository implements I_EtimClassRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, M_EtimClass::class); }

    public function findOneById(int $id): ?M_EtimClass { return $this->find($id); }

    public function findOneForProductAndClass(int $productId, string $classCode): ?M_EtimClass
    {
        return $this->createQueryBuilder('e')
            ->andWhere('IDENTITY(e.product) = :pid')
            ->andWhere('e.classCode = :cc')
            ->setParameter('pid', $productId)
            ->setParameter('cc', strtoupper($classCode))
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllForProduct(int $productId): array
    {
        return $this->createQueryBuilder('e')
            ->leftJoin('e.features', 'f')->addSelect('f')
            ->leftJoin('f.featureTranslations', 'ft')->addSelect('ft')
            ->leftJoin('f.unitTranslations', 'ut')->addSelect('ut')
            ->leftJoin('f.valueTranslations', 'vt')->addSelect('vt')
            ->leftJoin('e.classTranslations', 'ct')->addSelect('ct')
            ->leftJoin('e.groupTranslations', 'gt')->addSelect('gt')
            ->andWhere('IDENTITY(e.product) = :pid')
            ->setParameter('pid', $productId)
            ->orderBy('e.classCode', 'ASC')
            ->distinct()
            ->getQuery()
            ->getResult();
    }

    public function countForProduct(int $productId): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->andWhere('IDENTITY(e.product) = :pid')
            ->setParameter('pid', $productId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function save(M_EtimClass $class): void
    {
        $em = $this->getEntityManager();
        $em->persist($class);
        $em->flush();
    }

    public function remove(M_EtimClass $class): void
    {
        $em = $this->getEntityManager();
        $em->remove($class);
        $em->flush();
    }
}