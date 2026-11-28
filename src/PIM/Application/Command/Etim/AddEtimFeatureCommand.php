<?php

namespace App\PIM\Application\Command\Etim;

use App\PIM\Domain\Enum\Etim\E_EtimFeatureType;

final readonly class AddEtimFeatureCommand
{
    public function __construct(
        public int $etimClassId,
        public string $featureCode,
        public E_EtimFeatureType $featureType,
        public string $featureDescription,
        public ?string $unitCode = null,
        public ?string $unitDescription = null,
        public ?string $unitAbbreviation = null,
        public int $sortOrder = 0,
        /** @var string[] value codes with their labels, e.g. ['PC' => 'Personal computer'] */
        public array $codedValues = [],
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}