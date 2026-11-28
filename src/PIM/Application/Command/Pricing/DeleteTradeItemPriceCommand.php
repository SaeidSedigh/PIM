<?php

namespace App\PIM\Application\Command\Pricing;

final readonly class DeleteTradeItemPriceCommand
{
    public function __construct(public int $priceId,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,) {}
}