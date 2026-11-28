<?php

namespace App\PIM\Application\Command\Pricing;

final readonly class UpdatePriceListCommand
{
    public function __construct(
        public int $priceListId,
        public string $name,
        public ?string $countryCode = null,
        public ?int $channelId = null,
        public bool $isDefault = false,
        public bool $isActive = true,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}