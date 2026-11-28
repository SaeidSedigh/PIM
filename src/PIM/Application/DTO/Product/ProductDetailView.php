<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Product;

final readonly class ProductDetailView
{
    /**
     * @param CategoryLinkView[] $categories
     */
    public function __construct(
        public int $id,
        public int $workstationId,
        public string $code,
        public ?string $externalProductId,
        public ?string $manufacturerProductCode,
        public ?string $gtin,
        public string $productType,
        public string $productTypeLabel,
        public string $productKind,
        public string $productKindLabel,
        public ?int $manufacturerId,
        public ?string $manufacturerName,
        public ?int $brandId,
        public ?string $brandName,
        public ?string $weight,
        public ?string $weightUom,
        public ?string $width,
        public ?string $height,
        public ?string $depth,
        public ?string $dimensionUom,
        public ?string $volume,
        public ?string $volumeUom,
        public ?string $productStartDate,
        public bool $isTemplate,
        public bool $productRohs,
        public bool $productCeMark,
        public bool $productSds,
        public bool $productContainsBatteries,
        public bool $productReach,
        public string $status,
        public string $statusLabel,
        public string $statusBadgeClass,
        public int $version,
        public string $createdAt,
        public string $updatedAt,
        public ?string $submittedAt,
        public ?string $approvedAt,
        public ?string $approvedByUsername,
        public array $categories,
        public ?int $primaryCategoryId,
    ) {}
}