<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\TradeItem;

final readonly class TradeItemView
{
    public function __construct(
        public int $id,
        public int $productId,
        public string $code,
        public string $title,
        public ?string $gtin,
        public string $status,
        public string $statusLabel,
        public string $statusBadgeClass,
        public bool $isOrderable,
        public bool $isCurrentlyOrderable,
        public ?string $weight,
        public ?string $weightUom,
        public ?string $deliveryTimeDisplay,
        public string $updatedAt,
    ) {}
}