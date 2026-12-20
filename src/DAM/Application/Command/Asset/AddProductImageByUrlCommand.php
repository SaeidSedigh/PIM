<?php

declare(strict_types=1);

namespace App\DAM\Application\Command\Asset;

final readonly class AddProductImageByUrlCommand
{
    public function __construct(
        public int     $productId,
        public string  $sourceUrl,
        public array   $translations = [],
        public ?string $altTextEn    = null,   // legacy
        public bool    $setAsPrimary = false,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}