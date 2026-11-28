<?php

namespace App\PIM\Application\CommandHandler\CustomClass;

use App\PIM\Application\Command\CustomClass\UpdateFeatureCommand;
use App\PIM\Domain\Entity\CustomClass\M_CustomFeatureTranslation;
use App\PIM\Domain\Repository\I_CustomFeatureRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class UpdateFeatureHandler
{
    public function __construct(
        private I_CustomFeatureRepository $features,
        private AuditRecorder $audit
        ) {}

    public function __invoke(UpdateFeatureCommand $command): void
    {
        $feature = $this->features->findOneById($command->featureId)
            ?? throw new \DomainException('Feature not found.');

        $feature->setType($command->type);
        $feature->setUnitCode($command->unitCode);
        $feature->setSortOrder($command->sortOrder);
        $feature->setIsRequired($command->isRequired);
        $feature->setIsFilterable($command->isFilterable);
        $feature->setIsComparable($command->isComparable);

        $translation = $feature->getTranslationFor('en') ?? new M_CustomFeatureTranslation();
        if ($feature->getTranslationFor('en') === null) {
            $translation->setLanguage('en');
            $feature->addTranslation($translation);
        }
        $translation->setLabel($command->label);
        $translation->setHelpText($command->helpText);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_CustomFeature,
            entityId: (int) $feature->getId(),
            action: E_AuditAction::Updated,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->features->save($feature);
    }
}