<?php

namespace App\PIM\Application\DTO\TradeItem;

final readonly class TradeItemDetailView
{
    /** @param array<string, array{language: string, title: string, shortDescription: ?string, longDescription: ?string, marketingText: ?string, webText: ?string}> $translations */
    public function __construct(
        public int $id,
        public int $productId,
        public string $productCode,
        public string $code,
        public ?string $externalId,
        public ?string $gtin,
        public ?string $supplierCode,
        public string $status,
        public string $statusLabel,
        public string $statusBadgeClass,
        public bool $isOrderable,
        public bool $isCurrentlyOrderable,
        public bool $makeToStock,
        public bool $isCuttable,
        public ?string $weight,
        public ?string $weightUom,
        public ?string $width,
        public ?string $height,
        public ?string $depth,
        public ?string $dimensionUom,
        public ?string $volume,
        public ?string $volumeUom,
        public ?string $minimumOrderQuantity,
        public ?string $orderMultiple,
        public ?string $orderUom,
        public ?int $deliveryTimeMin,
        public ?int $deliveryTimeMax,
        public ?string $deliveryTimeUom,
        public ?string $packageTypeCode,
        public ?int $packages,
        public ?int $packagingStackable,
        public bool $packageFragile,
        public bool $packageBestBefore,
        public ?string $startDate,
        public string $createdAt,
        public string $updatedAt,
        public array $translations,
        public array $availableLanguages,
    ) {}
}