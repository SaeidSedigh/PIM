<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Application\BulkAction;

final readonly class BulkProductResult
{
    public function __construct(
        public int $productId,
        public string $productCode,
        public bool $success,
        public ?string $error,
    ) {}
}