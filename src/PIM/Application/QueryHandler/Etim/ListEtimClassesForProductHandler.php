<?php

declare(strict_types=1);

namespace App\PIM\Application\QueryHandler\Etim;

use App\PIM\Application\DTO\Etim\EtimClassView;
use App\PIM\Application\DTO\Etim\EtimCodedValueView;
use App\PIM\Application\DTO\Etim\EtimFeatureView;
use App\PIM\Application\Query\Etim\ListEtimClassesForProductQuery;
use App\PIM\Domain\Entity\Etim\M_EtimClass;
use App\PIM\Domain\Entity\Etim\M_EtimFeature;
use App\PIM\Domain\Entity\Etim\M_EtimValueTranslation;
use App\PIM\Domain\Enum\Etim\E_EtimFeatureType;
use App\PIM\Domain\Repository\I_EtimClassRepository;
final readonly class ListEtimClassesForProductHandler
{
    public function __construct(private I_EtimClassRepository $classes) {}

    /** @return EtimClassView[] */
    public function __invoke(ListEtimClassesForProductQuery $query): array
    {
        $items = $this->classes->findAllForProduct($query->productId);

        return array_map(
            fn (M_EtimClass $c) => $this->toView($c),
            $items,
        );
    }

    private function toView(M_EtimClass $c): EtimClassView
    {
        $features = [];
        $filled = 0;

        foreach ($c->getFeatures() as $f) {
            if ($f->isFilled()) { $filled++; }
            $features[] = $this->toFeatureView($f);
        }

        $total = $c->getFeatures()->count();
        $completeness = $total === 0 ? 1.0 : $filled / $total;

        return new EtimClassView(
            id: (int) $c->getId(),
            productId: (int) $c->getProduct()->getId(),
            classCode: $c->getClassCode(),
            classType: $c->getClassType()->value,
            classTypeLabel: $c->getClassType()->label(),
            classTypeBadgeClass: $c->getClassType()->badgeClass(),
            release: $c->getRelease(),
            classVersion: $c->getClassVersion(),
            groupCode: $c->getGroupCode(),
            classDescription: $c->getClassDescription('en'),
            groupDescription: $c->getGroupDescription('en'),
            features: $features,
            featureCount: $total,
            filledCount: $filled,
            completeness: $completeness,
            createdAt: $c->getCreatedAt()->format(\DATE_ATOM),
        );
    }

    private function toFeatureView(M_EtimFeature $f): EtimFeatureView
    {
        $unitDescription = null;
        $unitAbbreviation = null;
        foreach ($f->getUnitTranslations() as $ut) {
            if ($ut->getLanguage() === 'en') {
                $unitDescription = $ut->getDescription();
                $unitAbbreviation = $ut->getAbbreviation();
                break;
            }
        }

        $codedValues = [];
        foreach ($f->getValueTranslations() as $vt) {
            if ($vt->getLanguage() === 'en') {
                $codedValues[] = new EtimCodedValueView($vt->getValueCode(), $vt->getDescription());
            }
        }

        return new EtimFeatureView(
            id: (int) $f->getId(),
            code: $f->getFeatureCode(),
            description: $f->getFeatureDescription('en'),
            type: $f->getFeatureType()->value,
            typeLabel: $f->getFeatureType()->label(),
            unitCode: $f->getUnitCode(),
            unitDescription: $unitDescription,
            unitAbbreviation: $unitAbbreviation,
            sortOrder: $f->getSortOrder(),
            isFilled: $f->isFilled(),
            isNotApplicable: $f->isNotApplicable(),
            value: $f->getValueForType(),
            rawDisplay: $this->formatDisplayValue($f),
            codedValues: $codedValues,
        );
    }

    private function formatDisplayValue(M_EtimFeature $f): string
    {
        if (!$f->isFilled()) { return ''; }
        if ($f->isNotApplicable()) { return 'N/A'; }

        $t = $f->getFeatureType();
        $v = $f->getValueForType();

        if ($t->isRange() && is_array($v)) {
            return trim(($v['min'] ?? '') . ' – ' . ($v['max'] ?? ''));
        }
        if ($t === E_EtimFeatureType::MultiSelect && is_array($v)) {
            return implode(', ', $v);
        }
        if ($t->isBoolean()) {
            return $v === true ? 'Yes' : ($v === false ? 'No' : '');
        }

        $display = (string) $v;
        return $f->getUnitCode() !== null
            ? $display . ' ' . $f->getUnitCode()
            : $display;
    }
}