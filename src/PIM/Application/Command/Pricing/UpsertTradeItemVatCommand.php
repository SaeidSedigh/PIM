<?php

namespace App\PIM\Application\Command\Pricing;

use App\PIM\Domain\Enum\Pricing\E_VatType;

final readonly class UpsertTradeItemVatCommand
{
    public function __construct(
        public int $tradeItemId,
        public string $countryCode,
        public string $vatCode,
        public string|float $vatRate,
        public E_VatType $vatType = E_VatType::Standard,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}