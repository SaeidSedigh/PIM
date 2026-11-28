<?php

declare(strict_types=1);

namespace App\PIM\Application\QueryHandler\ApiToken;

use App\PIM\Application\DTO\ApiToken\ApiTokenView;
use App\PIM\Application\Query\ApiToken\ListApiTokensQuery;
use App\PIM\Domain\Entity\ApiToken\M_ApiToken;
use App\PIM\Domain\Repository\I_ApiTokenRepository;

final readonly class ListApiTokensHandler
{
    public function __construct(private I_ApiTokenRepository $tokens) {}

    /** @return ApiTokenView[] */
    public function __invoke(ListApiTokensQuery $query): array
    {
        return array_map(
            fn (M_ApiToken $t) => new ApiTokenView(
                id: (int) $t->getId(),
                name: $t->getName(),
                jti: $t->getJti(),
                userIdentifier: $t->getUser()->getUserIdentifier(),
                state: $t->isRevoked() ? 'revoked' : ($t->isExpired() ? 'expired' : 'active'),
                stateLabel: match (true) {
                    $t->isRevoked() => 'Revoked',
                    $t->isExpired() => 'Expired',
                    default => 'Active',
                },
                stateBadgeClass: match (true) {
                    $t->isRevoked() => 'bg-danger',
                    $t->isExpired() => 'bg-secondary',
                    default => 'bg-success',
                },
                createdAt: $t->getCreatedAt()->format(\DATE_ATOM),
                expiresAt: $t->getExpiresAt()->format(\DATE_ATOM),
                revokedAt: $t->getRevokedAt()?->format(\DATE_ATOM),
                lastUsedAt: $t->getLastUsedAt()?->format(\DATE_ATOM),
            ),
            $this->tokens->findAllOrdered(),
        );
    }
}