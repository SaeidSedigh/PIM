<?php

namespace App\PIM\Application\CommandHandler\Channel;

use App\PIM\Application\Command\Channel\CreateChannelCommand;
use App\PIM\Domain\Entity\Channel\M_Channel;
use App\PIM\Domain\Repository\I_ChannelRepository;
use App\Domain\Workstation\Repository\I_WorkstationRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class CreateChannelHandler
{
    public function __construct(
        private I_ChannelRepository $channels,
        private I_WorkstationRepository $workstations,
        private AuditRecorder $audit
    ) {}

    public function __invoke(CreateChannelCommand $command): int
    {
        $ws = $this->workstations->findOneById($command->workstationId)
            ?? throw new \DomainException('Workstation not found.');

        if ($this->channels->findOneByCode($command->workstationId, $command->code) !== null) {
            throw new \DomainException(sprintf('A channel with code "%s" already exists.', $command->code));
        }

        $c = new M_Channel();
        $c->assignOwningWorkstation($ws);
        $c->setCode($command->code);
        $c->setName($command->name);
        $c->setType($command->type);
        $c->setBaseUrl($command->baseUrl);
        $c->setSortOrder($command->sortOrder);
        $this->channels->save($c);
        
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_CHANNEL,
            entityId: (int) $c->getId(),
            action: E_AuditAction::ChannelCreated,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workStationId ?? null,
            reason: $command->reason ?? null,
        );

        return (int) $c->getId();
    }
}