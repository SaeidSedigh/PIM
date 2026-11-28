<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Pricing;

final readonly class PriceListView
{
    public function __construct(
        public int $id,
        public string $code,
        public string $name,
        public string $currency,
        public ?string $countryCode,
        public ?int $channelId,
        public ?string $channelCode,
        public ?string $channelName,
        public bool $isDefault,
        public bool $isActive,
        public int $priceCount,
        public string $createdAt,
    ) {}
}