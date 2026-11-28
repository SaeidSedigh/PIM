<?php

namespace App\PIM\Application\CommandHandler\CustomClass;

use App\PIM\Application\Command\CustomClass\AddValueToFeatureCommand;
use App\PIM\Domain\Entity\CustomClass\M_CustomValue;
use App\PIM\Domain\Entity\CustomClass\M_CustomValueTranslation;
use App\PIM\Domain\Repository\I_CustomFeatureRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;


final readonly class AddValueToFeatureHandler
{
    public function __construct(
        private I_CustomFeatureRepository $features,
        private AuditRecorder $audit) {}

    public function __invoke(AddValueToFeatureCommand $command): int
    {
        $feature = $this->features->findOneById($command->featureId)
            ?? throw new \DomainException('Feature not found.');

        if (!$feature->getType()->isCoded()) {
            throw new \DomainException('Only coded feature types (A and M) may have allowed values.');
        }

        $normalizedCode = strtolower(trim($command->code));
        if ($feature->getValueByCode($normalizedCode) !== null) {
            throw new \DomainException(sprintf('A value with code "%s" already exists.', $command->code));
        }

        $value = new M_CustomValue();
        $value->setCode($normalizedCode);
        $value->setSortOrder($command->sortOrder);

        $translation = new M_CustomValueTranslation();
        $translation->setLanguage('en');
        $translation->setLabel($command->label);
        $value->addTranslation($translation);
        
        $feature->addValue($value);
        $this->features->save($feature);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_CustomFeature,
            entityId: (int) $feature->getId(),
            action: E_AuditAction::CustomFeatureAddValue,
            actorUserId: $command->actorUserId,
            changedFields : ["Value ID"=>(int) $value->getId()],
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        return (int) $value->getId();
    }
}