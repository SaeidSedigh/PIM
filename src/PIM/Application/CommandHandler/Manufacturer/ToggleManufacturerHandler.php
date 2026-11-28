<?php

namespace App\PIM\Application\CommandHandler\Manufacturer;

use App\PIM\Application\Command\Manufacturer\ToggleManufacturerCommand;
use App\PIM\Domain\Repository\I_ManufacturerRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class ToggleManufacturerHandler
{
    public function __construct(
        private I_ManufacturerRepository $manufacturers,
        private AuditRecorder $audit
        ) {}

    public function __invoke(ToggleManufacturerCommand $command): void
    {
        $m = $this->manufacturers->findOneById($command->manufacturerId)
            ?? throw new \DomainException('Manufacturer not found.');

        $m->setIsActive($command->activate);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_MANUFACTURER,
            entityId: (int) $m->getId(),
            action: E_AuditAction::ManufacturerToggled,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->manufacturers->save($m);
    }
}