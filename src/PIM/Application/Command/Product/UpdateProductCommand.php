<?php

declare(strict_types=1);

namespace App\PIM\Application\Command\Product;

use App\PIM\Domain\Enum\Product\E_ProductKind;
use App\PIM\Domain\Enum\Product\E_ProductType;

final readonly class UpdateProductCommand
{
    public function __construct(
        public int $productId,
        public int $actorUserId,
        public E_ProductType $productType,
        public E_ProductKind $productKind,
        public ?int $manufacturerId = null,
        public ?int $brandId = null,
        public ?string $externalProductId = null,
        public ?string $manufacturerProductCode = null,
        public ?string $productGtin = null,
        public ?string $weight = null,
        public ?string $weightUom = null,
        public ?string $width = null,
        public ?string $height = null,
        public ?string $depth = null,
        public ?string $dimensionUom = null,
        public ?string $volume = null,
        public ?string $volumeUom = null,
        public ?\DateTimeImmutable $productStartDate = null,
        public bool $isTemplate = false,
        public bool $productRohs = false,
        public bool $productCeMark = false,
        public bool $productSds = false,
        public bool $productContainsBatteries = false,
        public bool $productReach = false,
    ) {}
}