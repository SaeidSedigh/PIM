<?php

namespace App\PIM\Application\CommandHandler\Brand;

use App\PIM\Application\Command\Brand\CreateBrandCommand;
use App\PIM\Domain\Entity\Brand\M_Brand;
use App\PIM\Domain\Repository\I_BrandRepository;
use App\PIM\Domain\Repository\I_ManufacturerRepository;
use App\Domain\Workstation\Repository\I_WorkstationRepository;
use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class CreateBrandHandler
{
    public function __construct(
        private I_BrandRepository $brands,
        private I_ManufacturerRepository $manufacturers,
        private I_WorkstationRepository $workstations,
        private AuditRecorder $audit
    ) {}

    public function __invoke(CreateBrandCommand $command): int
    {
        $ws = $this->workstations->findOneById($command->workstationId)
            ?? throw new \DomainException('Workstation not found.');

        $manufacturer = $this->manufacturers->findOneById($command->manufacturerId)
            ?? throw new \DomainException('Manufacturer not found.');

        if ($this->brands->findOneByName($command->workstationId, $command->name) !== null) {
            throw new \DomainException(sprintf('A brand named "%s" already exists in this workstation.', $command->name));
        }

        $b = new M_Brand();
        $b->assignOwningWorkstation($ws);
        $b->setName($command->name);
        $b->setManufacturer($manufacturer);
        $b->setLogoUrl($command->logoUrl);

        $this->brands->save($b);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_BRAND,
            entityId: (int) $b->getId(),
            action: E_AuditAction::BrandCreated,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workStationId ?? null,
            reason: $command->reason ?? null,
        );
        return (int) $b->getId();
    }
}