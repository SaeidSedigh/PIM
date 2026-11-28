<?php

namespace App\PIM\Application\CommandHandler\Etim;

use App\PIM\Application\Command\Etim\AddEtimFeatureCommand;
use App\PIM\Application\Service\Etim\EtimService;
use App\PIM\Domain\Entity\Etim\M_EtimValueTranslation;
use App\PIM\Domain\Repository\I_EtimClassRepository;
use App\PIM\Domain\Repository\I_EtimFeatureRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class AddEtimFeatureHandler
{
    public function __construct(
        private I_EtimClassRepository $classes,
        private I_EtimFeatureRepository $features,
        private EtimService $etim,
        private AuditRecorder $audit
    ) {}

    public function __invoke(AddEtimFeatureCommand $command): int
    {
        $class = $this->classes->findOneById($command->etimClassId)
            ?? throw new \DomainException('ETIM class not found.');

        $feature = $this->etim->addFeature(
            class: $class,
            featureCode: $command->featureCode,
            featureType: $command->featureType,
            featureDescription: $command->featureDescription,
            unitCode: $command->unitCode,
            unitDescription: $command->unitDescription,
            unitAbbreviation: $command->unitAbbreviation,
            sortOrder: $command->sortOrder,
        );

        // Add coded value descriptions if the feature is C or M type
        if ($command->featureType->isCoded() && $command->codedValues !== []) {
            foreach ($command->codedValues as $code => $description) {
                if (trim((string) $description) === '') {
                    continue;
                }
                $t = new M_EtimValueTranslation();
                $t->setFeature($feature);
                $t->setLanguage('en');
                $t->setValueCode((string) $code);
                $t->setDescription((string) $description);
                $feature->addValueTranslation($t);
            }
            $this->features->save($feature);
        }
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_ETIM,
            entityId: (int)$feature->getId(),
            action: E_AuditAction::ETIMAddValue,
            actorUserId: $command->actorUserId,
            #changedFields : ["EtimClassId"=> (int) $class->getId()],
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        return (int) $feature->getId();
    }
}