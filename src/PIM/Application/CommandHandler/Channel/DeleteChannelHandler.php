<?php

namespace App\PIM\Application\CommandHandler\Channel;

use App\PIM\Application\Command\Channel\DeleteChannelCommand;
use App\PIM\Domain\Repository\I_ChannelRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class DeleteChannelHandler
{
    public function __construct(
        private I_ChannelRepository $channels,
        private AuditRecorder $audit
        ) {}

    public function __invoke(DeleteChannelCommand $command): void
    {
        $c = $this->channels->findOneById($command->channelId)
            ?? throw new \DomainException('Channel not found.');
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_CHANNEL,
            entityId: (int) $c->getId(),
            action: E_AuditAction::Deleted,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workStationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->channels->remove($c);
    }
}