<?php
namespace App\PIM\Application\QueryHandler\CustomClass;

use App\PIM\Application\DTO\CustomClass\ProductCustomAttachmentView;
use App\PIM\Application\DTO\CustomClass\ProductFeatureValueView;
use App\PIM\Application\DTO\CustomClass\CustomValueView;
use App\PIM\Application\Query\CustomClass\GetProductCustomAttachmentsQuery;
use App\PIM\Domain\Entity\CustomClass\M_CustomClassAttachment;
use App\PIM\Domain\Entity\CustomClass\M_CustomFeature;
use App\PIM\Domain\Entity\CustomClass\M_CustomFeatureValue;
use App\PIM\Domain\Repository\I_CustomClassAttachmentRepository;
use App\PIM\Domain\Enum\CustomClass\E_CustomFeatureType;

final readonly class GetProductCustomAttachmentsHandler
{
    public function __construct(private I_CustomClassAttachmentRepository $attachments) {}

    /** @return ProductCustomAttachmentView[] */
    public function __invoke(GetProductCustomAttachmentsQuery $query): array
    {
        $attachments = $this->attachments->findForProductWithValues($query->productId);
        return array_map(fn (M_CustomClassAttachment $a) => $this->toView($a), $attachments);
    }

    private function toView(M_CustomClassAttachment $a): ProductCustomAttachmentView
    {
        $class = $a->getCustomClass();
        $features = [];

        foreach ($class->getFeatures() as $feature) {
            $value = $a->getValueFor($feature);

            // Populate coded-value options for A (coded) and M types
            $codedValues = [];
            if ($feature->getType() === E_CustomFeatureType::AlphaNumeric
                || $feature->getType() === E_CustomFeatureType::MultiSelect) {
                foreach ($feature->getValues() as $cv) {
                    $codedValues[] = new CustomValueView(
                        id: (int) $cv->getId(),
                        code: $cv->getCode(),
                        label: $cv->getLabelFor('en'),
                        sortOrder: $cv->getSortOrder(),
                    );
                }
            }

            // For A (coded) we expose the selected value ID; for others, the raw payload
            $rawValue = $value?->getValueForType($feature->getType());
            if ($feature->getType() === E_CustomFeatureType::AlphaNumeric && $codedValues !== []) {
                $rawValue = $value?->getCodedValue()?->getId();
            }

            $features[] = new ProductFeatureValueView(
                featureId: (int) $feature->getId(),
                featureCode: $feature->getCode(),
                featureLabel: $feature->getLabelFor('en'),
                type: $feature->getType()->value,
                typeLabel: $feature->getType()->label(),
                unitCode: $feature->getUnitCode(),
                isRequired: $feature->isRequired(),
                isFilled: $value !== null && $value->isFilled(),
                isNotApplicable: $value?->isNotApplicable() ?? false,
                value: $rawValue,
                rawDisplay: $this->formatDisplayValue($feature, $value),
                codedValues: $codedValues,
            );
        }

        return new ProductCustomAttachmentView(
            attachmentId: (int) $a->getId(),
            classId: (int) $class->getId(),
            classCode: $class->getCode(),
            className: $class->getName(),
            classIsDeprecated: $class->isDeprecated(),
            features: $features,
            missingRequiredFeatureCodes: $a->getMissingRequiredFeatureCodes(),
        );
    }

    private function formatDisplayValue(M_CustomFeature $feature, ?M_CustomFeatureValue $value): string
    {
        if ($value === null || !$value->isFilled()) {
            return '';
        }
        if ($value->isNotApplicable()) {
            return 'N/A';
        }

        $t = $feature->getType();

        // Coded A: label from the coded value
        if ($t === E_CustomFeatureType::AlphaNumeric && $value->getCodedValue() !== null) {
            return $value->getCodedValue()->getLabelFor('en');
        }

        // Multi-select: join labels
        if ($t === E_CustomFeatureType::MultiSelect) {
            $labels = [];
            $selectedIds = $value->getCodedValueIds();
            foreach ($feature->getValues() as $cv) {
                if (in_array((int) $cv->getId(), $selectedIds, true)) {
                    $labels[] = $cv->getLabelFor('en');
                }
            }
            return implode(', ', $labels);
        }

        $v = $value->getValueForType($t);

        if ($t === E_CustomFeatureType::Range && is_array($v)) {
            return trim(($v['min'] ?? '') . ' – ' . ($v['max'] ?? ''));
        }
        if ($t === E_CustomFeatureType::Logical) {
            return $v === true ? 'Yes' : ($v === false ? 'No' : '');
        }

        $display = (string) $v;
        return $feature->getUnitCode() !== null
            ? $display . ' ' . $feature->getUnitCode()
            : $display;
    }
}