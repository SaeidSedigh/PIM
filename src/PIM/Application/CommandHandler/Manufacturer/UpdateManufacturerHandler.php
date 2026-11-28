<?php

namespace App\PIM\Application\CommandHandler\Manufacturer;

use App\PIM\Application\Command\Manufacturer\UpdateManufacturerCommand;
use App\PIM\Domain\Repository\I_ManufacturerRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class UpdateManufacturerHandler
{
    public function __construct(
        private I_ManufacturerRepository $manufacturers,
        private AuditRecorder $audit
        ) {}

    public function __invoke(UpdateManufacturerCommand $command): void
    {
        $m = $this->manufacturers->findOneById($command->manufacturerId)
            ?? throw new \DomainException('Manufacturer not found.');

        $existing = $this->manufacturers->findOneByName((int) $m->getOwningWorkstation()->getId(), $command->name);
        if ($existing !== null && $existing->getId() !== $m->getId()) {
            throw new \DomainException(sprintf('A manufacturer named "%s" already exists in this workstation.', $command->name));
        }

        $m->setName($command->name);
        $m->setCountryCode($command->countryCode);
        $m->setExternalId($command->externalId);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_MANUFACTURER,
            entityId: (int) $m->getId(),
            action: E_AuditAction::ManufacturerUpdated,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->manufacturers->save($m);
    }
}