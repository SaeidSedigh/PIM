<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Application\AdvancedSearch;

use App\PIM\Domain\Enum\Product\E_ProductStatus;

final readonly class ParsedProductFilters
{
    /** @param E_ProductStatus[] $statuses */
    public function __construct(
        public array $statuses = [],
        public ?string $manufacturerName = null,
        public ?string $brandName = null,
        public ?string $gtin = null,
        public ?string $code = null,
        public ?string $freeText = null,
    ) {}

    public function isEmpty(): bool
    {
        return $this->statuses === []
            && $this->manufacturerName === null
            && $this->brandName === null
            && $this->gtin === null
            && $this->code === null
            && $this->freeText === null;
    }
}