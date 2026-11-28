<?php

namespace App\PIM\Application\DTO\Etim;

final readonly class EtimFeatureView
{
    /** @param EtimCodedValueView[] $codedValues */
    public function __construct(
        public int $id,
        public string $code,
        public string $description,
        public string $type,
        public string $typeLabel,
        public ?string $unitCode,
        public ?string $unitDescription,
        public ?string $unitAbbreviation,
        public int $sortOrder,
        public bool $isFilled,
        public bool $isNotApplicable,
        public mixed $value,
        public string $rawDisplay,
        public array $codedValues,
    ) {}
}