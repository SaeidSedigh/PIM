<?php
declare(strict_types=1);

namespace App\PIM\Application\Service\Audit;

use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Repository\I_AuditLogRepository;

final class AuditRecorder
{
    public function __construct(
        private readonly I_AuditLogRepository $repository,
    ) {
    }

    /**
     * Record an audit entry. Does NOT flush — caller flushes the transaction.
     *
     * @param array<string, array{old: mixed, new: mixed}>|null $changedFields
     */
    public function record(
        string $entityType,
        int $entityId,
        E_AuditAction $action,
        ?int $actorUserId = null,
        ?int $actorWorkstationId = null,
        ?array $changedFields = null,
        ?string $reason = null,
    ): M_AuditLog {
        $audit = M_AuditLog::record(
            entityType: $entityType,
            entityId: $entityId,
            action: $action,
            actorUserId: $actorUserId,
            actorWorkstationId: $actorWorkstationId,
            changedFields: $changedFields,
            reason: $reason,
        );

        $this->repository->saveAndFlush($audit);

        return $audit;
    }

    /**
     * Record a change by comparing before/after snapshots.
     * Automatically skips unchanged fields.
     *
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     * @param list<string>         $ignoreKeys
     */
    public function recordChange(
        string $entityType,
        int $entityId,
        E_AuditAction $action,
        array $before,
        array $after,
        ?int $actorUserId = null,
        ?int $actorWorkstationId = null,
        ?string $reason = null,
        array $ignoreKeys = ['updatedAt', 'updated_on', 'createdAt', 'created_at'],
    ): M_AuditLog {
        $changes = M_AuditLog::diff($before, $after, $ignoreKeys);
        $changes = M_AuditLog::redact($changes);

        return $this->record(
            entityType: $entityType,
            entityId: $entityId,
            action: $action,
            actorUserId: $actorUserId,
            actorWorkstationId: $actorWorkstationId,
            changedFields: $changes,
            reason: $reason,
        );
    }
}