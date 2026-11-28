<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\CustomClass;

final readonly class ProductFeatureValueView
{
    /**
     * @param mixed $value For Range: ['min' => ?, 'max' => ?], MultiSelect: int[]
     */
    public function __construct(
        public int $featureId,
        public string $featureCode,
        public string $featureLabel,
        public string $type,
        public string $typeLabel,
        public ?string $unitCode,
        public bool $isRequired,
        public bool $isFilled,
        public bool $isNotApplicable,
        public mixed $value,
        public string $rawDisplay,
        public array $codedValues
    ) {}
}