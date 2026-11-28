<?php

namespace App\PIM\Application\CommandHandler\Brand;

use App\PIM\Application\Command\Brand\UpdateBrandCommand;
use App\PIM\Domain\Repository\I_BrandRepository;
use App\PIM\Domain\Repository\I_ManufacturerRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;



final readonly class UpdateBrandHandler
{
    public function __construct(
        private I_BrandRepository $brands,
        private I_ManufacturerRepository $manufacturers,
        private AuditRecorder $audit
    ) {}

    public function __invoke(UpdateBrandCommand $command): void
    {
        $b = $this->brands->findOneById($command->brandId)
            ?? throw new \DomainException('Brand not found.');

        $manufacturer = $this->manufacturers->findOneById($command->manufacturerId)
            ?? throw new \DomainException('Manufacturer not found.');

        $existing = $this->brands->findOneByName((int) $b->getOwningWorkstation()->getId(), $command->name);
        if ($existing !== null && $existing->getId() !== $b->getId()) {
            throw new \DomainException(sprintf('A brand named "%s" already exists in this workstation.', $command->name));
        }

        $b->setName($command->name);
        $b->setManufacturer($manufacturer);
        $b->setLogoUrl($command->logoUrl);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_BRAND,
            entityId: (int) $b->getId(),
            action: E_AuditAction::BrandUpdated,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workStationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->brands->save($b);
    }
}