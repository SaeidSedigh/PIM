<?php

namespace App\PIM\Application\Command\TradeItem;

final readonly class UpsertTradeItemTranslationCommand
{
    public function __construct(
        public int $tradeItemId,
        public string $language,
        public string $title,
        public ?string $shortDescription = null,
        public ?string $longDescription = null,
        public ?string $marketingText = null,
        public ?string $webText = null,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}