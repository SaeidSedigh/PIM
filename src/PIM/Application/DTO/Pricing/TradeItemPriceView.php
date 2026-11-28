<?php

namespace App\PIM\Application\DTO\Pricing;

final readonly class TradeItemPriceView
{
    public function __construct(
        public int $id,
        public int $priceListId,
        public string $priceListCode,
        public string $priceListName,
        public string $currency,
        public bool $priceListIsDefault,
        public ?string $netPrice,
        public ?string $grossPrice,
        public ?string $suggestedPrice,
        public bool $priceOnRequest,
        public ?string $startDate,
        public ?string $endDate,
        public bool $isCurrentlyActive,
        public string $updatedAt,
    ) {}
}