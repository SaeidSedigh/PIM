<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\ApiToken;

use App\Domain\User\Repository\I_UserRepository;
use App\Domain\Workstation\Repository\I_WorkstationRepository;
use App\PIM\Application\Command\ApiToken\CreateApiTokenCommand;
use App\PIM\Application\DTO\ApiToken\ApiTokenView;
use App\PIM\Application\DTO\ApiToken\CreatedApiTokenResult;
use App\PIM\Domain\Entity\ApiToken\M_ApiToken;
use App\PIM\Domain\Repository\I_ApiTokenRepository;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWSProvider\JWSProviderInterface;


use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;


final readonly class CreateApiTokenHandler
{
    private const MIN_TTL_DAYS = 1;
    private const MAX_TTL_DAYS = 730;

    public function __construct(
        private I_UserRepository $users,
        private I_WorkstationRepository $workstations,
        private I_ApiTokenRepository $tokens,
        private JWSProviderInterface $jwsProvider,
        private AuditRecorder $audit
    ) {}

    public function __invoke(CreateApiTokenCommand $command): CreatedApiTokenResult
    {
        $user = $this->users->findOneById($command->userId)
            ?? throw new \DomainException('User not found.');

        $ws = $this->workstations->findOneById($command->workstationId)
            ?? throw new \DomainException('Workstation not found.');

        if ($user->getWorkstation()?->getId() !== $ws->getId()) {
            throw new \DomainException('User does not belong to this workstation.');
        }

        $ttl = max(self::MIN_TTL_DAYS, min(self::MAX_TTL_DAYS, $command->ttlDays));

        $jti = $this->uuidV4();
        $now = time();
        $expiresAt = $now + ($ttl * 86400);

        $payload = [
            'username' => $user->getUserIdentifier(),
            'roles'    => $user->getRoles(),
            'iat'      => $now,
            'exp'      => $expiresAt,
            'jti'      => $jti,
        ];

        $signed = $this->jwsProvider->create($payload);
        $rawToken = $signed->getToken();

        $token = new M_ApiToken();
        $token->assignOwningWorkstation($ws);
        $token->setUser($user);
        $token->setJti($jti);
        $token->setName($command->name);
        $token->setExpiresAt((new \DateTimeImmutable())->setTimestamp($expiresAt));

        $this->tokens->save($token);

        $this->audit->record(
            entityType: M_AuditLog::ENTITY_AuditLog,
            entityId: (int) $token->getId(),
            action: E_AuditAction::Created,
            actorUserId: $command->actorUserId ?? null,
            reason: $command->reason ?? null,
        );
        return new CreatedApiTokenResult(
            rawToken: $rawToken,
            view: new ApiTokenView(
                id: (int) $token->getId(),
                name: $token->getName(),
                jti: $token->getJti(),
                userIdentifier: $user->getUserIdentifier(),
                state: 'active',
                stateLabel: 'Active',
                stateBadgeClass: 'bg-success',
                createdAt: $token->getCreatedAt()->format(\DATE_ATOM),
                expiresAt: $token->getExpiresAt()->format(\DATE_ATOM),
                revokedAt: null,
                lastUsedAt: null,
            ),
        );
    }

    private function uuidV4(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}