<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\CustomClass;

final readonly class ProductCustomAttachmentView
{
    /** @param ProductFeatureValueView[] $features */
    public function __construct(
        public int $attachmentId,
        public int $classId,
        public string $classCode,
        public string $className,
        public bool $classIsDeprecated, 
        public array $features,
        public array $missingRequiredFeatureCodes,
    ) {}
}