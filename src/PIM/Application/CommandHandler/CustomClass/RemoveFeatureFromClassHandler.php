<?php
namespace App\PIM\Application\CommandHandler\CustomClass;

use App\PIM\Application\Command\CustomClass\RemoveFeatureFromClassCommand;
use App\PIM\Domain\Repository\I_CustomFeatureRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class RemoveFeatureFromClassHandler
{
    public function __construct(
        private I_CustomFeatureRepository $features,
        private AuditRecorder $audit
    ) {}

    public function __invoke(RemoveFeatureFromClassCommand $command): void
    {
        $feature = $this->features->findOneById($command->featureId)
            ?? throw new \DomainException('Feature not found.');

        // If values exist, the RESTRICT FK on custom_feature_values will block
        // the delete with a QueryException. Catch it and give a friendlier error.
        try {
            $this->features->remove($feature);
            $this->audit->record(
                entityType: M_AuditLog::ENTITY_CustomFeature,
                entityId: $command->featureId,
                action: E_AuditAction::Deleted,
                actorUserId: $command->actorUserId,
                actorWorkstationId: $command->workstationId ?? null,
                reason: $command->reason ?? null,
            );
            
        } catch (\Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException) {
            throw new \DomainException(
                'Cannot delete: this feature has values set on one or more products. '
                . 'Detach all products that use this class, then delete the feature.',
            );
        }
    }
}