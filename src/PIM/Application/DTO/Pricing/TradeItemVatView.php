<?php

namespace App\PIM\Application\DTO\Pricing;

final readonly class TradeItemVatView
{
    public function __construct(
        public string $countryCode,
        public string $vatCode,
        public string $vatRate,
        public string $vatType,
        public string $vatTypeLabel,
        public string $vatTypeBadgeClass,
    ) {}
}