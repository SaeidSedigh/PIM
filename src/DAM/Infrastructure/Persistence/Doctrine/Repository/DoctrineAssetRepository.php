<?php

declare(strict_types=1);

namespace App\DAM\Infrastructure\Persistence\Doctrine\Repository;

use App\DAM\Domain\Entity\Asset\M_Asset;
use App\DAM\Domain\Enum\Asset\E_AssetType;
use App\DAM\Domain\Repository\I_AssetRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_Asset>
 */
final class DoctrineAssetRepository extends ServiceEntityRepository implements I_AssetRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_Asset::class);
    }

    public function findOneById(int $id): ?M_Asset
    {
        return $this->find($id);
    }

    public function findAllForProduct(int $productId): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('IDENTITY(a.product) = :pid')
            ->setParameter('pid', $productId)
            ->orderBy('a.sortOrder', 'ASC')
            ->addOrderBy('a.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findImagesForProduct(int $productId): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('IDENTITY(a.product) = :pid')
            ->andWhere('a.type = :t')
            ->setParameter('pid', $productId)
            ->setParameter('t', E_AssetType::Image)
            ->orderBy('a.sortOrder', 'ASC')
            ->addOrderBy('a.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function save(M_Asset $asset): void
    {
        $em = $this->getEntityManager();
        $em->persist($asset);
        $em->flush();
    }

    public function remove(M_Asset $asset): void
    {
        $em = $this->getEntityManager();
        $em->remove($asset);
        $em->flush();
    }
}