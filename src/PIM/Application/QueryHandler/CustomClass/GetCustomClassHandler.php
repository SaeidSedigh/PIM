<?php

namespace App\PIM\Application\QueryHandler\CustomClass;

use App\PIM\Application\DTO\CustomClass\CustomClassDetailView;
use App\PIM\Application\DTO\CustomClass\CustomClassView;
use App\PIM\Application\DTO\CustomClass\CustomFeatureView;
use App\PIM\Application\DTO\CustomClass\CustomValueView;
use App\PIM\Application\Query\CustomClass\GetCustomClassQuery;
use App\PIM\Domain\Entity\CustomClass\M_CustomFeature;
use App\PIM\Domain\Entity\CustomClass\M_CustomValue;
use App\PIM\Domain\Repository\I_CustomClassAttachmentRepository;
use App\PIM\Domain\Repository\I_CustomClassRepository;

final readonly class GetCustomClassHandler
{
    public function __construct(
        private I_CustomClassRepository $classes,
        private I_CustomClassAttachmentRepository $attachments,
    ) {}

    public function __invoke(GetCustomClassQuery $query): CustomClassDetailView
    {
        $class = $this->classes->findOneById($query->classId)
            ?? throw new \DomainException('Custom class not found.');

        $features = [];
        foreach ($class->getFeatures() as $f) {
            $features[] = $this->toFeatureView($f);
        }

        return new CustomClassDetailView(
            class: new CustomClassView(
                id: (int) $class->getId(),
                workstationId: (int) $class->getOwningWorkstation()->getId(),
                code: $class->getCode(),
                name: $class->getName(),
                description: $class->getDescription(),
                isDeprecated: $class->isDeprecated(),
                featureCount: $class->getFeatures()->count(),
                attachmentCount: $this->attachments->countForClass((int) $class->getId()),
                createdAt: $class->getCreatedAt()->format(\DATE_ATOM),
            ),
            features: $features,
        );
    }

    private function toFeatureView(M_CustomFeature $f): CustomFeatureView
    {
        $values = [];
        foreach ($f->getValues() as $v) {
            $values[] = new CustomValueView(
                id: (int) $v->getId(),
                code: $v->getCode(),
                label: $v->getLabelFor('en'),
                sortOrder: $v->getSortOrder(),
            );
        }

        return new CustomFeatureView(
            id: (int) $f->getId(),
            classId: (int) $f->getCustomClass()->getId(),
            code: $f->getCode(),
            label: $f->getLabelFor('en'),
            helpText: $f->getTranslationFor('en')?->getHelpText(),
            type: $f->getType()->value,
            typeLabel: $f->getType()->label(),
            unitCode: $f->getUnitCode(),
            sortOrder: $f->getSortOrder(),
            isRequired: $f->isRequired(),
            isFilterable: $f->isFilterable(),
            isComparable: $f->isComparable(),
            values: $values,
        );
    }
}