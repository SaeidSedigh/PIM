<?php

namespace App\PIM\Application\Command\Pricing;

final readonly class DeletePriceListCommand
{
    public function __construct(
        public int $priceListId,
        
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,) {}
}