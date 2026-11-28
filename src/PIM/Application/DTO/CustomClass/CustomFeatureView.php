<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\CustomClass;

final readonly class CustomFeatureView
{
    /** @param CustomValueView[] $values */
    public function __construct(
        public int $id,
        public int $classId,
        public string $code,
        public string $label,
        public ?string $helpText,
        public string $type,
        public string $typeLabel,
        public ?string $unitCode,
        public int $sortOrder,
        public bool $isRequired,
        public bool $isFilterable,
        public bool $isComparable,
        public array $values,
    ) {}
}