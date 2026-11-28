<?php

namespace App\PIM\Application\Command\CustomClass;

use App\PIM\Domain\Enum\CustomClass\E_CustomFeatureType;

final readonly class AddFeatureToClassCommand
{
    public function __construct(
        public int $classId,
        public string $code,
        public string $label,
        public E_CustomFeatureType $type,
        public ?string $unitCode = null,
        public ?string $helpText = null,
        public int $sortOrder = 0,
        public bool $isRequired = false,
        public bool $isFilterable = false,
        public bool $isComparable = false,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}