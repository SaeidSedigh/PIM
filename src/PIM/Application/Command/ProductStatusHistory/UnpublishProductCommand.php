<?php
namespace App\PIM\Application\Command\ProductStatusHistory;


final readonly class UnpublishProductCommand
{
    public function __construct(
        public int $productId,
        public int $actorUserId,
        public bool $republish,
        // audit:
        public ?string $reason = null,
    ) {}
}