<?php

declare(strict_types=1);

namespace App\PIM\Application\Service\Etim;

use App\PIM\Domain\Entity\Etim\M_EtimClass;
use App\PIM\Domain\Entity\Etim\M_EtimClassTranslation;
use App\PIM\Domain\Entity\Etim\M_EtimFeature;
use App\PIM\Domain\Entity\Etim\M_EtimFeatureTranslation;
use App\PIM\Domain\Entity\Etim\M_EtimGroupTranslation;
use App\PIM\Domain\Entity\Etim\M_EtimUnitTranslation;
use App\PIM\Domain\Entity\Etim\M_EtimValueTranslation;
use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Enum\Etim\E_EtimClassType;
use App\PIM\Domain\Enum\Etim\E_EtimFeatureType;
use App\PIM\Domain\Repository\I_EtimClassRepository;
use App\PIM\Domain\Repository\I_EtimFeatureRepository;

final readonly class EtimService
{
    public function __construct(
        private I_EtimClassRepository $classes,
        private I_EtimFeatureRepository $features,
    ) {}

    /**
     * Attach an ETIM class to a product. Creates:
     *   - etim_classes row
     *   - etim_class_translations (en, description)
     *   - etim_group_translations (en, description) if groupCode non-empty
     */
    public function attachClass(
        M_Product $product,
        string $classCode,
        E_EtimClassType $classType,
        string $release,
        int $classVersion,
        string $groupCode,
        string $classDescription,
        string $groupDescription = '',
    ): M_EtimClass {
        if ($product->getEtimClassByCode($classCode) !== null) {
            throw new \DomainException(sprintf(
                'Product "%s" is already classified under ETIM class %s.',
                $product->getInternalProductCode(),
                $classCode,
            ));
        }

        $class = new M_EtimClass();
        $class->setProduct($product);
        $class->assignOwningWorkstation($product->getOwningWorkstation());
        $class->setClassCode($classCode);
        $class->setClassType($classType);
        $class->setRelease($release);
        $class->setClassVersion($classVersion);
        $class->setGroupCode($groupCode);

        $classTranslation = new M_EtimClassTranslation();
        $classTranslation->setLanguage('en');
        $classTranslation->setDescription($classDescription);
        $class->addClassTranslation($classTranslation);

        if ($groupDescription !== '') {
            $groupTranslation = new M_EtimGroupTranslation();
            $groupTranslation->setLanguage('en');
            $groupTranslation->setDescription($groupDescription);
            $class->addGroupTranslation($groupTranslation);
        }

        $product->addEtimClass($class);
        $this->classes->save($class);

        return $class;
    }

    /**
     * Add a feature to an ETIM class. Creates:
     *   - etim_features row
     *   - etim_feature_translations (en)
     *   - etim_unit_translations (en) if unitCode non-empty
     */
    public function addFeature(
        M_EtimClass $class,
        string $featureCode,
        E_EtimFeatureType $featureType,
        string $featureDescription,
        ?string $unitCode = null,
        ?string $unitDescription = null,
        ?string $unitAbbreviation = null,
        int $sortOrder = 0,
    ): M_EtimFeature {
        if ($class->getFeatureByCode($featureCode) !== null) {
            throw new \DomainException(sprintf(
                'Feature %s already exists on ETIM class %s.',
                $featureCode,
                $class->getClassCode(),
            ));
        }

        $feature = new M_EtimFeature();
        $feature->setEtimClass($class);
        $feature->setFeatureCode($featureCode);
        $feature->setFeatureType($featureType);
        $feature->setUnitCode($unitCode);
        $feature->setSortOrder($sortOrder);

        $featureTranslation = new M_EtimFeatureTranslation();
        $featureTranslation->setLanguage('en');
        $featureTranslation->setDescription($featureDescription);
        $feature->addFeatureTranslation($featureTranslation);

        if ($unitCode !== null && $unitCode !== '') {
            $unitTranslation = new M_EtimUnitTranslation();
            $unitTranslation->setLanguage('en');
            $unitTranslation->setDescription($unitDescription ?? $unitCode);
            $unitTranslation->setAbbreviation($unitAbbreviation);
            $feature->addUnitTranslation($unitTranslation);
        }

        $class->addFeature($feature);
        $this->classes->save($class);

        return $feature;
    }

    /**
     * Set a feature's value. Clears other typed columns via setValueForType().
     */
    public function fillFeatureValue(M_EtimFeature $feature, mixed $value, bool $notApplicable = false): void
    {
        $feature->setNotApplicable($notApplicable);
        $feature->setValueForType($feature->getFeatureType(), $notApplicable ? null : $value);
        $this->features->save($feature);
    }

    /**
     * Add a coded value's description. Used for C / M type features where the
     * ETIM standard defines a value code but the display label is
     * per-installation.
     */
    public function addValueDescription(
        M_EtimFeature $feature,
        string $valueCode,
        string $description,
        string $language = 'en',
    ): M_EtimValueTranslation {
        $t = new M_EtimValueTranslation();
        $t->setFeature($feature);
        $t->setLanguage($language);
        $t->setValueCode($valueCode);
        $t->setDescription($description);
        $feature->addValueTranslation($t);
        $this->features->save($feature);

        return $t;
    }

    /**
     * What fraction of this class's features are filled?
     * Used for the publish-gate integration in Part 2.
     */
    public function completenessFor(M_EtimClass $class): float
    {
        $total = $class->getFeatures()->count();
        if ($total === 0) { return 1.0; }

        $filled = 0;
        foreach ($class->getFeatures() as $f) {
            if ($f->isFilled()) { $filled++; }
        }
        return $filled / $total;
    }
}