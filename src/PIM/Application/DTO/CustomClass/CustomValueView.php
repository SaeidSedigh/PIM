<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\CustomClass;

final readonly class CustomValueView
{
    public function __construct(
        public int $id,
        public string $code,
        public string $label,
        public int $sortOrder,
    ) {}
}