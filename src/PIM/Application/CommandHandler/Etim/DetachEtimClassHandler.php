<?php
namespace App\PIM\Application\CommandHandler\Etim;

use App\PIM\Application\Command\Etim\DetachEtimClassCommand;
use App\PIM\Domain\Repository\I_EtimClassRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class DetachEtimClassHandler
{
    public function __construct(
        private I_EtimClassRepository $classes,
        private AuditRecorder $audit
    ) {}

    public function __invoke(DetachEtimClassCommand $command): void
    {
        $class = $this->classes->findOneById($command->etimClassId)
            ?? throw new \DomainException('ETIM class not found.');

        if ($class->getProduct() !== null) {
            $class->getProduct()->removeEtimClass($class);
        }
        $ProductId = (int)$class->getProduct()->getId();
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_PRODUCT,
            entityId: $ProductId,
            action: E_AuditAction::ProductEtimDettached,
            actorUserId: $command->actorUserId,
            changedFields : ["EtimClassId"=> (int) $class->getId()],
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        
        $this->classes->remove($class);
    }
}