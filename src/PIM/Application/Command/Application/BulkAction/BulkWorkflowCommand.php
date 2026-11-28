<?php

declare(strict_types=1);

namespace App\PIM\Application\Command\Application\BulkAction;

final readonly class BulkWorkflowCommand
{
    /** @param int[] $productIds */
    public function __construct(
        public array $productIds,
        public string $transitionKey,      // 'submit' | 'approve' | 'reject' | 'publish'
        public int $actorUserId,
        public ?string $note = null,
    ) {}
}