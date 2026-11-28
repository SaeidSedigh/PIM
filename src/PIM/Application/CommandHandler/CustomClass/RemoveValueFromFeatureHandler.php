<?php
namespace App\PIM\Application\CommandHandler\CustomClass;

use App\PIM\Application\Command\CustomClass\RemoveValueFromFeatureCommand;
use App\PIM\Domain\Repository\I_CustomValueRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;


final readonly class RemoveValueFromFeatureHandler
{
    public function __construct(
        private I_CustomValueRepository $values,
        private AuditRecorder $audit) {}

    public function __invoke(RemoveValueFromFeatureCommand $command): void
    {
        $value = $this->values->findOneById($command->valueId)
            ?? throw new \DomainException('Value not found.');
        
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_CustomFeature,
            entityId: (int) $value->getFeature()->getId(),
            action: E_AuditAction::CustomFeatureRemoveValue,
            actorUserId: $command->actorUserId,
            changedFields : ["Value ID"=>(int) $value->getId()],
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        // FK on custom_feature_values.coded_value_id is SET NULL, so existing
        // values that reference this coded value survive as null. That is fine
        // — the historical data is preserved; the user just loses the label.
        $this->values->remove($value);
    }
}