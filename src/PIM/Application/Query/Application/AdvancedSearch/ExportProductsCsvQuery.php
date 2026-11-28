<?php

declare(strict_types=1);

namespace App\PIM\Application\Query\Application\AdvancedSearch;

use App\PIM\Domain\Enum\Product\E_ProductStatus;

final readonly class ExportProductsCsvQuery
{
    /**
     * @param E_ProductStatus[] $statuses
     * @param int[] $categoryIds
     */
    public function __construct(
        public array $statuses = [],
        public array $categoryIds = [],
        public ?int $manufacturerId = null,
        public ?string $manufacturerName = null,
        public ?int $brandId = null,
        public ?string $brandName = null,
        public ?string $search = null,
        public ?string $gtin = null,
    ) {}
}