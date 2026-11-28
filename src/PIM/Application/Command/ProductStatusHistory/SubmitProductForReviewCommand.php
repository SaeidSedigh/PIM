<?php

declare(strict_types=1);

namespace App\PIM\Application\Command\ProductStatusHistory;

final readonly class SubmitProductForReviewCommand
{
    public function __construct(
        public int $productId,
        public int $actorUserId,
        public ?string $note = null,
        // audit:
        public ?string $reason = null,
    ) {}
}