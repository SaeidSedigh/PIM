<?php

declare(strict_types=1);

namespace App\DAM\Application\DTO\Asset;

final readonly class AssetView
{
    /**
     * @param array<string, string> $altTextByLanguage language => alt text
     */
    public function __construct(
        public int $id,
        public int $productId,
        public string $type,
        public string $typeLabel,
        public string $sourceType,
        public ?string $sourceUrl,
        public ?string $publicUrl,           // ← add this
        public ?string $mimeType,
        public ?int $widthPx,
        public ?int $heightPx,
        public ?int $sizeBytes,
        public bool $isPrimary,
        public bool $forInternalUse,
        public int $sortOrder,
        public string $createdAt,
        public array $altTextByLanguage,
    ) {}
}