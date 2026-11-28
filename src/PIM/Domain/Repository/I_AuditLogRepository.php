<?php
declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\Audit\M_AuditLog;

interface I_AuditLogRepository
{
    public function save(M_AuditLog $audit): void;
    public function flush(): void;
    public function saveAndFlush(M_AuditLog $audit): void;

    /** @return list<M_AuditLog> */
    public function findByEntity(string $entityType, int $entityId, int $limit = 100, int $offset = 0): array;

    /** @return list<M_AuditLog> */
    public function findByActor(int $actorUserId, int $limit = 100, int $offset = 0): array;

    /** @return list<M_AuditLog> */
    public function findRecent(int $limit = 50): array;

    public function countByEntity(string $entityType, int $entityId): int;
}