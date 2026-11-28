<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\Sync;

use App\PIM\Domain\Entity\Sync\M_SyncDlq;
use App\PIM\Domain\Repository\I_SyncDlqRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_SyncDlq>
 */
final class DoctrineSyncDlqRepository extends ServiceEntityRepository implements I_SyncDlqRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_SyncDlq::class);
    }

    public function findOneById(int $id): ?M_SyncDlq
    {
        return $this->find($id);
    }

    public function findOpenForProductChannel(int $productId, int $channelId): ?M_SyncDlq
    {
        return $this->createQueryBuilder('d')
            ->andWhere('IDENTITY(d.product) = :pid')
            ->andWhere('IDENTITY(d.channel) = :cid')
            ->andWhere('d.resolvedAt IS NULL')
            ->setParameter('pid', $productId)
            ->setParameter('cid', $channelId)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllOpen(): array
    {
        return $this->createQueryBuilder('d')
            ->leftJoin('d.product', 'p')->addSelect('p')
            ->leftJoin('d.channel', 'c')->addSelect('c')
            ->andWhere('d.resolvedAt IS NULL')
            ->orderBy('d.firstFailedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findAll(int $limit = 200): array
    {
        return $this->createQueryBuilder('d')
            ->leftJoin('d.product', 'p')->addSelect('p')
            ->leftJoin('d.channel', 'c')->addSelect('c')
            ->orderBy('d.firstFailedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countOpen(): int
    {
        return (int) $this->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->andWhere('d.resolvedAt IS NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findOpenEligibleForRetry(int $maxRetries): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.resolvedAt IS NULL')
            ->andWhere('d.retryCount < :max')
            ->setParameter('max', $maxRetries)
            ->orderBy('d.firstFailedAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function save(M_SyncDlq $entry): void
    {
        $em = $this->getEntityManager();
        $em->persist($entry);
        $em->flush();
    }

    public function remove(M_SyncDlq $entry): void
    {
        $em = $this->getEntityManager();
        $em->remove($entry);
        $em->flush();
    }
}