<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\ApiToken;

final readonly class ApiTokenView
{
    public function __construct(
        public int $id,
        public string $name,
        public string $jti,
        public string $userIdentifier,
        public string $state,              // 'active' | 'revoked' | 'expired'
        public string $stateLabel,
        public string $stateBadgeClass,
        public string $createdAt,
        public string $expiresAt,
        public ?string $revokedAt,
        public ?string $lastUsedAt,
    ) {}
}