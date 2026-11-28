<?php

declare(strict_types=1);

namespace App\PIM\Application\Service\Channel;

final readonly class ChannelSyncResult
{
    public function __construct(
        public bool $success,
        public ?string $externalId = null,
        public ?string $error = null,
    ) {}

    public static function success(string $externalId): self
    {
        return new self(true, $externalId, null);
    }

    public static function failure(string $error): self
    {
        return new self(false, null, $error);
    }
}