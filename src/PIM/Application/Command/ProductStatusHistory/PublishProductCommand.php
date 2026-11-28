<?php
namespace App\PIM\Application\Command\ProductStatusHistory;


final readonly class PublishProductCommand
{
    public function __construct(
        public int $productId,
        public int $actorUserId,
        // audit:
        public ?string $reason = null,
    ) {}
}