<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\Sync\M_SyncDlq;

interface I_SyncDlqRepository
{
    public function findOneById(int $id): ?M_SyncDlq;

    public function findOpenForProductChannel(int $productId, int $channelId): ?M_SyncDlq;

    /** @return M_SyncDlq[] — open (unresolved) entries, newest first */
    public function findAllOpen(): array;

    /** @return M_SyncDlq[] — everything, newest first */
    public function findAll(int $limit = 200): array;

    public function countOpen(): int;

    /** @return M_SyncDlq[] — open entries eligible for retry (retry_count < max) */
    public function findOpenEligibleForRetry(int $maxRetries): array;

    public function save(M_SyncDlq $entry): void;
    public function remove(M_SyncDlq $entry): void;
}