<?php

namespace App\PIM\Application\Command\Pricing;

final readonly class UpsertTradeItemPriceCommand
{
    public function __construct(
        public int $tradeItemId,
        public int $priceListId,
        public ?string $netPrice = null,
        public ?string $grossPrice = null,
        public ?string $suggestedPrice = null,
        public ?string $externalPriceId = null,
        public ?\DateTimeImmutable $startDate = null,
        public ?\DateTimeImmutable $endDate = null,
        public bool $priceOnRequest = false,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}