<?php

declare(strict_types=1);

namespace App\PIM\Application\Command\ProductTranslation;

final readonly class DeleteProductTranslationCommand
{
    public function __construct(
        public int $productId,
        public string $language,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}