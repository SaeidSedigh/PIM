<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\CustomClass;

use App\PIM\Application\Command\CustomClass\SetProductFeatureValuesCommand;
use App\PIM\Domain\Entity\CustomClass\M_CustomFeature;
use App\PIM\Domain\Enum\CustomClass\E_CustomFeatureType;
use App\PIM\Domain\Repository\I_CustomClassAttachmentRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;


final readonly class SetProductFeatureValuesHandler
{
    public function __construct(
        private I_CustomClassAttachmentRepository $attachments,
        private AuditRecorder $audit
        ) {}

    public function __invoke(SetProductFeatureValuesCommand $command): void
    {
        $attachment = $this->attachments->findOneById($command->attachmentId)
            ?? throw new \DomainException('Attachment not found.');

        $class = $attachment->getCustomClass();

        $validFeatures = [];
        foreach ($class->getFeatures() as $f) {
            $validFeatures[(int) $f->getId()] = $f;
        }
        foreach (array_keys($command->valuesByFeatureId) as $fid) {
            if (!isset($validFeatures[(int) $fid])) {
                throw new \DomainException(sprintf('Feature id %d does not belong to class "%s".', $fid, $class->getCode()));
            }
        }

        foreach ($command->valuesByFeatureId as $featureId => $payload) {
            /** @var M_CustomFeature $feature */
            $feature = $validFeatures[(int) $featureId];
            $isNa = $payload['not_applicable'] ?? false;
            $rawValue = $payload['value'] ?? null;

            // Skip unfilled and non-N/A inputs (treat as "no change")
            if ($rawValue === null || $rawValue === '' || $rawValue === []) {
                if (!$isNa) {
                    continue;
                }
            }

            $value = $attachment->ensureValueFor($feature);

            if ($isNa) {
                // Mark N/A and clear the typed payload
                $value->setValueForType($feature->getType(), null);
                $value->setNotApplicable(true);
                continue;
            }

            $value->setNotApplicable(false);

            // Route coded A through setCodedValue()
            if ($feature->getType() === E_CustomFeatureType::AlphaNumeric
                && $feature->getValues()->count() > 0) {
                $codedId = (int) $rawValue;
                $coded = null;
                foreach ($feature->getValues() as $cv) {
                    if ((int) $cv->getId() === $codedId) {
                        $coded = $cv;
                        break;
                    }
                }
                if ($coded === null) {
                    throw new \DomainException(sprintf(
                        'Coded value %d is not valid for feature "%s".',
                        $codedId,
                        $feature->getCode(),
                    ));
                }
                $value->setCodedValue($coded);
                continue;
            }
            // All other types go through the typed setter
            $value->setValueForType($feature->getType(), $rawValue);
        }
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_CustomClass,
            entityId: (int) $attachment->getId(),
            action: E_AuditAction::CustomClassFeatureAdded,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->attachments->save($attachment);
    }
}