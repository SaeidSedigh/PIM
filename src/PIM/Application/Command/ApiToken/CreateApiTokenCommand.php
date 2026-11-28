<?php

declare(strict_types=1);

namespace App\PIM\Application\Command\ApiToken;

final readonly class CreateApiTokenCommand
{
    public function __construct(
        public int $workstationId,
        public int $userId,
        public string $name,
        public int $ttlDays,
    ) {}
}