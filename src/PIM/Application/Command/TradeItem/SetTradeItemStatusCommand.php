<?php

namespace App\PIM\Application\Command\TradeItem;

use App\PIM\Domain\Enum\Product\E_ProductStatus;

final readonly class SetTradeItemStatusCommand
{
    public function __construct(
        public int $tradeItemId,
        public E_ProductStatus $status,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}