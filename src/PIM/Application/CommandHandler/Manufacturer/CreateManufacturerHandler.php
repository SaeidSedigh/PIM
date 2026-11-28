<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\Manufacturer;

use App\PIM\Application\Command\Manufacturer\CreateManufacturerCommand;
use App\PIM\Domain\Entity\Manufacturer\M_Manufacturer;
use App\PIM\Domain\Repository\I_ManufacturerRepository;
use App\Domain\Workstation\Repository\I_WorkstationRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class CreateManufacturerHandler
{
    public function __construct(
        private I_ManufacturerRepository $manufacturers,
        private I_WorkstationRepository $workstations,
        private AuditRecorder $audit
    ) {}

    public function __invoke(CreateManufacturerCommand $command): int
    {
        $ws = $this->workstations->findOneById($command->workstationId)
            ?? throw new \DomainException('Workstation not found.');

        if ($this->manufacturers->findOneByName($command->workstationId, $command->name) !== null) {
            throw new \DomainException(sprintf('A manufacturer named "%s" already exists in this workstation.', $command->name));
        }

        $m = new M_Manufacturer();
        $m->assignOwningWorkstation($ws);
        $m->setName($command->name);
        $m->setCountryCode($command->countryCode);
        $m->setExternalId($command->externalId);

        $this->manufacturers->save($m);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_MANUFACTURER,
            entityId: (int) $m->getId(),
            action: E_AuditAction::ManufacturerCreated,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        return (int) $m->getId();
    }
}