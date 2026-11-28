<?php
namespace App\PIM\Application\Command\ProductStatusHistory;

final readonly class RejectProductCommand
{
    public function __construct(
        public int $productId,
        public int $actorUserId,
        public string $note,
        // audit:
        public ?string $reason = null,
    ) {}
}