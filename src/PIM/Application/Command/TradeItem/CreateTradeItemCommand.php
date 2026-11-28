<?php

declare(strict_types=1);

namespace App\PIM\Application\Command\TradeItem;

final readonly class CreateTradeItemCommand
{
    public function __construct(
        public int $productId,
        public string $internalCode,
        public ?string $externalId = null,
        public ?string $gtin = null,
        public ?string $supplierCode = null,
        public ?string $weight = null,
        public ?string $weightUom = null,
        public ?string $width = null,
        public ?string $height = null,
        public ?string $depth = null,
        public ?string $dimensionUom = null,
        public ?string $volume = null,
        public ?string $volumeUom = null,
        public ?string $minimumOrderQuantity = null,
        public ?string $orderMultiple = null,
        public ?string $orderUom = null,
        public ?int $deliveryTimeMin = null,
        public ?int $deliveryTimeMax = null,
        public ?\App\PIM\Domain\TradeItem\Enum\E_DeliveryTimeUom $deliveryTimeUom = null,
        public bool $isOrderable = true,
        public bool $makeToStock = true,
        public bool $isCuttable = false,
        public ?string $packageTypeCode = null,
        public ?int $packages = null,
        public ?int $packagingStackable = null,
        public bool $packageFragile = false,
        public bool $packageBestBefore = false,
        public ?\DateTimeImmutable $startDate = null,
        // Translation (English by default)
        public ?string $title = null,
        public ?string $shortDescription = null,
        public ?string $longDescription = null,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}