<?php

namespace App\PIM\Application\Command\TradeItem;

final readonly class DeleteTradeItemCommand
{
    public function __construct(
        public int $tradeItemId,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,) {}
}