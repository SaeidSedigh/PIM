<?php
declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\Audit;

use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Domain\Repository\I_AuditLogRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_AuditLog>
 */
final class DoctrineAuditLogRepository extends ServiceEntityRepository implements I_AuditLogRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_AuditLog::class);
    }

    public function save(M_AuditLog $audit): void
    {
        // Persist only — caller is responsible for flushing the transaction.
        $this->getEntityManager()->persist($audit);
    }

    public function flush(): void
    {
        $this->getEntityManager()->flush();
    }

    public function saveAndFlush(M_AuditLog $audit): void
    {
        $this->save($audit);
        $this->flush();
    }

    /** @return list<M_AuditLog> */
    public function findByEntity(string $entityType, int $entityId, int $limit = 100, int $offset = 0): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.entityType = :type')
            ->andWhere('a.entityId = :id')
            ->setParameter('type', $entityType)
            ->setParameter('id', $entityId)
            ->orderBy('a.createdAt', 'DESC')
            ->addOrderBy('a.id', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    /** @return list<M_AuditLog> */
    public function findByActor(int $actorUserId, int $limit = 100, int $offset = 0): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.actorUserId = :uid')
            ->setParameter('uid', $actorUserId)
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    /** @return list<M_AuditLog> */
    public function findRecent(int $limit = 50): array
    {
        return $this->createQueryBuilder('a')
            ->orderBy('a.createdAt', 'DESC')
            ->addOrderBy('a.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countByEntity(string $entityType, int $entityId): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->andWhere('a.entityType = :type')
            ->andWhere('a.entityId = :id')
            ->setParameter('type', $entityType)
            ->setParameter('id', $entityId)
            ->getQuery()
            ->getSingleScalarResult();
    }
}