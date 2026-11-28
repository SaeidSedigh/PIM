<?php

namespace App\PIM\Application\DTO\Etim;

final readonly class EtimClassView
{
    /** @param EtimFeatureView[] $features */
    public function __construct(
        public int $id,
        public int $productId,
        public string $classCode,
        public string $classType,
        public string $classTypeLabel,
        public string $classTypeBadgeClass,
        public string $release,
        public int $classVersion,
        public string $groupCode,
        public string $classDescription,
        public string $groupDescription,
        public array $features,
        public int $featureCount,
        public int $filledCount,
        public float $completeness,
        public string $createdAt,
    ) {}
}