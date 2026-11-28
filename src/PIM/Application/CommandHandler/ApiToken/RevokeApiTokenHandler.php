<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\ApiToken;

use App\PIM\Application\Command\ApiToken\RevokeApiTokenCommand;
use App\PIM\Domain\Repository\I_ApiTokenRepository;

final readonly class RevokeApiTokenHandler
{
    public function __construct(private I_ApiTokenRepository $tokens) {}

    public function __invoke(RevokeApiTokenCommand $command): void
    {
        $token = $this->tokens->findOneById($command->tokenId)
            ?? throw new \DomainException('Token not found.');

        if ($token->isRevoked()) {
            return; // idempotent
        }

        $token->revoke();
        $this->tokens->save($token);
    }
}