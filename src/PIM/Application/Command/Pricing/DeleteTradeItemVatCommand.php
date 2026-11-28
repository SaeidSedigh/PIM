<?php

namespace App\PIM\Application\Command\Pricing;

final readonly class DeleteTradeItemVatCommand
{
    public function __construct(
        public int $tradeItemId,
        public string $countryCode,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}