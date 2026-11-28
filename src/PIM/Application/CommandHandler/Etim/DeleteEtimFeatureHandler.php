<?php

namespace App\PIM\Application\CommandHandler\Etim;

use App\PIM\Application\Command\Etim\DeleteEtimFeatureCommand;
use App\PIM\Domain\Repository\I_EtimFeatureRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class DeleteEtimFeatureHandler
{
    public function __construct(
        private I_EtimFeatureRepository $features,
        private AuditRecorder $audit
        ) {}

    public function __invoke(DeleteEtimFeatureCommand $command): void
    {
        $feature = $this->features->findOneById($command->etimFeatureId)
            ?? throw new \DomainException('ETIM feature not found.');
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_ETIM,
            entityId: (int)$feature->getId(),
            action: E_AuditAction::ETIMRemoveValue,
            actorUserId: $command->actorUserId,
            #changedFields : ["EtimClassId"=> (int) $class->getId()],
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->features->remove($feature);
    }
}