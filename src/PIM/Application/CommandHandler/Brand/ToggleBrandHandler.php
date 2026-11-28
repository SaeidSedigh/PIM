<?php

namespace App\PIM\Application\CommandHandler\Brand;

use App\PIM\Application\Command\Brand\ToggleBrandCommand;
use App\PIM\Domain\Brand\Entity\M_Brand;
use App\PIM\Domain\Repository\I_BrandRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;


final readonly class ToggleBrandHandler
{
    public function __construct(
        private I_BrandRepository $brands,
        private AuditRecorder $audit
    ) {}

    public function __invoke(ToggleBrandCommand $command): void
    {
        $b = $this->brands->findOneById($command->brandId)
            ?? throw new \DomainException('Brand not found.');

        $b->setIsActive($command->activate);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_BRAND,
            entityId: (int) $b->getId(),
            action: E_AuditAction::BrandToggled,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workStationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->brands->save($b);
    }
}