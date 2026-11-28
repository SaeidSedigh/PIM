<?php

declare(strict_types=1);

namespace App\DAM\Application\Command\Asset;

final readonly class AddProductImageByUrlCommand
{
    public function __construct(
        public int $productId,
        public string $sourceUrl,
        public ?string $altTextEn = null,
        public bool $setAsPrimary = false,
        public bool $forInternalUse = false,
    ) {}
}