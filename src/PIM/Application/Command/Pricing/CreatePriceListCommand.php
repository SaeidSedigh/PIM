<?php

declare(strict_types=1);

namespace App\PIM\Application\Command\Pricing;

final readonly class CreatePriceListCommand
{
    public function __construct(
        public int $workstationId,
        public string $code,
        public string $name,
        public string $currency = 'EUR',
        public ?string $countryCode = null,
        public ?int $channelId = null,
        public bool $isDefault = false,
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}