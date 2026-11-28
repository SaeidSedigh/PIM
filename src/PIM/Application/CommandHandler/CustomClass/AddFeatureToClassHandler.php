<?php

namespace App\PIM\Application\CommandHandler\CustomClass;

use App\PIM\Application\Command\CustomClass\AddFeatureToClassCommand;
use App\PIM\Domain\Entity\CustomClass\M_CustomFeature;
use App\PIM\Domain\Entity\CustomClass\M_CustomFeatureTranslation;
use App\PIM\Domain\Repository\I_CustomClassRepository;
use App\PIM\Domain\Repository\I_CustomFeatureRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;


final readonly class AddFeatureToClassHandler
{
    public function __construct(
        private I_CustomClassRepository $classes,
        private I_CustomFeatureRepository $features,
        private AuditRecorder $audit
    ) {}

    public function __invoke(AddFeatureToClassCommand $command): int
    {
        $class = $this->classes->findOneById($command->classId)
            ?? throw new \DomainException('Custom class not found.');

        if ($class->isDeprecated()) {
            throw new \DomainException('Cannot add features to a deprecated class.');
        }

        if ($this->features->findOneByClassAndCode($command->classId, $command->code) !== null) {
            throw new \DomainException(sprintf('A feature with code "%s" already exists in this class.', $command->code));
        }

        $feature = new M_CustomFeature();
        $feature->setCode($command->code);
        $feature->setType($command->type);
        $feature->setUnitCode($command->unitCode);
        $feature->setSortOrder($command->sortOrder);
        $feature->setIsRequired($command->isRequired);
        $feature->setIsFilterable($command->isFilterable);
        $feature->setIsComparable($command->isComparable);

        $translation = new M_CustomFeatureTranslation();
        $translation->setLanguage('en');
        $translation->setLabel($command->label);
        $translation->setHelpText($command->helpText);
        $feature->addTranslation($translation);

        $class->addFeature($feature);
        $this->classes->save($class);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_CustomFeature,
            entityId: (int) $feature->getId(),
            action: E_AuditAction::Created,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        return (int) $feature->getId();
    }
}