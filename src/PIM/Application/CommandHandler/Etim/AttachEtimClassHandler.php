<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\Etim;

use App\PIM\Application\Command\Etim\AttachEtimClassCommand;
use App\PIM\Application\Service\Etim\EtimService;
use App\PIM\Domain\Repository\I_ProductRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class AttachEtimClassHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private EtimService $etim,
        private AuditRecorder $audit
    ) {}

    public function __invoke(AttachEtimClassCommand $command): int
    {
        $product = $this->products->findOneById($command->productId)
            ?? throw new \DomainException('Product not found.');

        $class = $this->etim->attachClass(
            product: $product,
            classCode: $command->classCode,
            classType: $command->classType,
            release: $command->release,
            classVersion: $command->classVersion,
            groupCode: $command->groupCode,
            classDescription: $command->classDescription,
            groupDescription: $command->groupDescription,
        );
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_PRODUCT,
            entityId: $command->productId,
            action: E_AuditAction::ProductEtimAttached,
            actorUserId: $command->actorUserId,
            changedFields : ["EtimClassId"=> (int) $class->getId()],
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );

        return (int) $class->getId();
    }
}