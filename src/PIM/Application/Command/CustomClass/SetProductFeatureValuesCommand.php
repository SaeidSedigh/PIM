<?php

namespace App\PIM\Application\Command\CustomClass;

final readonly class SetProductFeatureValuesCommand
{
    /**
     * @param array<int, array{value: mixed, not_applicable: bool}> $valuesByFeatureId
     *        Keyed by feature id. `value` is the type-specific payload (see
     *        M_CustomFeatureValue::setValueForType()).
     */
    public function __construct(
        public int $attachmentId,
        public array $valuesByFeatureId,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}