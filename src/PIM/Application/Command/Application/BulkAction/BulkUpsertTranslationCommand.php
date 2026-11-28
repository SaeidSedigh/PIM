<?php

declare(strict_types=1);

namespace App\PIM\Application\Command\Application\BulkAction;

final readonly class BulkUpsertTranslationCommand
{
    /** @param int[] $productIds */
    public function __construct(
        public array $productIds,
        public string $language,
        public string $title,
        public ?string $shortDescription = null,
        public bool $overwrite = false,
    ) {}
}