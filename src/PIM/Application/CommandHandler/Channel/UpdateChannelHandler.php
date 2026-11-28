<?php

namespace App\PIM\Application\CommandHandler\Channel;

use App\PIM\Application\Command\Channel\UpdateChannelCommand;
use App\PIM\Domain\Repository\I_ChannelRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class UpdateChannelHandler
{
    public function __construct(private I_ChannelRepository $channels,
    private AuditRecorder $audit) {}

    public function __invoke(UpdateChannelCommand $command): void
    {
        $c = $this->channels->findOneById($command->channelId)
            ?? throw new \DomainException('Channel not found.');

        $c->setName($command->name);
        $c->setType($command->type);
        $c->setBaseUrl($command->baseUrl);
        $c->setSortOrder($command->sortOrder);
        $c->setIsActive($command->isActive);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_CHANNEL,
            entityId: (int) $c->getId(),
            action: E_AuditAction::Updated,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->channels->save($c);
    }
}