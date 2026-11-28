<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Product;

final readonly class ProductListItemView
{
    public function __construct(
        public int $id,
        public string $code,
        public string $title,          // ← new: primary translation title or fallback to code
        public string $status,
        public string $statusLabel,
        public string $statusBadgeClass,
        public ?string $manufacturerName,
        public ?string $brandName,
        public ?string $gtin,
        public int $version,
        public string $updatedAt,
        public ?string $primaryImageUrl,
    ) {
    }
}