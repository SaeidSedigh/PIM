<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\ApiToken;

use App\PIM\Application\Command\ApiToken\RevokeApiTokenCommand;
use App\PIM\Domain\Repository\I_ApiTokenRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class RevokeApiTokenHandler
{
    public function __construct(
        private I_ApiTokenRepository $tokens,
        private AuditRecorder $audit) {}

    public function __invoke(RevokeApiTokenCommand $command): void
    {
        $token = $this->tokens->findOneById($command->tokenId)
            ?? throw new \DomainException('Token not found.');

        if ($token->isRevoked()) {
            return; // idempotent
        }

        $token->revoke();
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_AuditLog,
            entityId: (int) $token->getId(),
            action: E_AuditAction::Deleted,
            actorUserId: $command->actorUserId ?? null,
            reason: $command->reason ?? null,
        );
        $this->tokens->save($token);
    }
}