<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Etim;

use App\PIM\Domain\Enum\Etim\E_EtimFeatureType;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\Etim\DoctrineEtimFeatureRepository::class)]
#[ORM\Table(name: 'etim_features')]
#[ORM\UniqueConstraint(name: 'uniq_etim_feature_class_code', columns: ['etim_id', 'feature_code'])]
#[ORM\Index(name: 'idx_etim_feature_class_order', columns: ['etim_id', 'sort_order'])]
class M_EtimFeature
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'feature_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_EtimClass::class, inversedBy: 'features')]
    #[ORM\JoinColumn(name: 'etim_id', referencedColumnName: 'etim_id', nullable: false, onDelete: 'CASCADE')]
    private M_EtimClass $etimClass;

    #[ORM\Column(name: 'feature_code', type: Types::STRING, length: 20)]
    private string $featureCode = '';

    #[ORM\Column(name: 'feature_type', type: Types::STRING, length: 1, enumType: E_EtimFeatureType::class)]
    private E_EtimFeatureType $featureType = E_EtimFeatureType::Alphanumeric;

    #[ORM\Column(name: 'unit_code', type: Types::STRING, length: 20, nullable: true)]
    private ?string $unitCode = null;

    #[ORM\Column(name: 'value_code', type: Types::STRING, length: 50, nullable: true)]
    private ?string $valueCode = null;

    #[ORM\Column(name: 'numeric_value', type: Types::DECIMAL, precision: 18, scale: 6, nullable: true)]
    private ?string $numericValue = null;

    #[ORM\Column(name: 'logical_value', type: Types::BOOLEAN, nullable: true)]
    private ?bool $logicalValue = null;

    #[ORM\Column(name: 'range_min', type: Types::DECIMAL, precision: 18, scale: 6, nullable: true)]
    private ?string $rangeMin = null;

    #[ORM\Column(name: 'range_max', type: Types::DECIMAL, precision: 18, scale: 6, nullable: true)]
    private ?string $rangeMax = null;

    /** Multi-select coded values, JSON array of code strings (for M type). */
    #[ORM\Column(name: 'value_codes', type: Types::JSON, nullable: true)]
    private ?array $valueCodes = null;

    #[ORM\Column(name: 'not_applicable', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $notApplicable = false;

    #[ORM\Column(name: 'sort_order', type: Types::INTEGER, options: ['default' => 0])]
    private int $sortOrder = 0;

    /** @var Collection<int, M_EtimFeatureTranslation> */
    #[ORM\OneToMany(targetEntity: M_EtimFeatureTranslation::class, mappedBy: 'feature', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $featureTranslations;

    /** @var Collection<int, M_EtimUnitTranslation> */
    #[ORM\OneToMany(targetEntity: M_EtimUnitTranslation::class, mappedBy: 'feature', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $unitTranslations;

    /** @var Collection<int, M_EtimValueTranslation> */
    #[ORM\OneToMany(targetEntity: M_EtimValueTranslation::class, mappedBy: 'feature', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $valueTranslations;

    public function __construct()
    {
        $this->featureTranslations = new ArrayCollection();
        $this->unitTranslations = new ArrayCollection();
        $this->valueTranslations = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getEtimClass(): M_EtimClass { return $this->etimClass; }
    public function setEtimClass(M_EtimClass $c): self { $this->etimClass = $c; return $this; }

    public function getFeatureCode(): string { return $this->featureCode; }
    public function setFeatureCode(string $code): self
    {
        $code = strtoupper(trim($code));
        if (!preg_match('/^[A-Z0-9]{1,20}$/', $code)) {
            throw new \DomainException('ETIM feature code must be 1–20 uppercase alphanumerics (e.g. EF000039).');
        }
        $this->featureCode = $code;
        return $this;
    }

    public function getFeatureType(): E_EtimFeatureType { return $this->featureType; }
    public function setFeatureType(E_EtimFeatureType $t): self { $this->featureType = $t; return $this; }

    public function getUnitCode(): ?string { return $this->unitCode; }
    public function setUnitCode(?string $u): self { $this->unitCode = $u !== '' ? $u : null; return $this; }

    public function getValueCode(): ?string { return $this->valueCode; }
    public function getValueCodes(): array { return $this->valueCodes ?? []; }

    public function getNumericValue(): ?string { return $this->numericValue; }
    public function getLogicalValue(): ?bool { return $this->logicalValue; }
    public function getRangeMin(): ?string { return $this->rangeMin; }
    public function getRangeMax(): ?string { return $this->rangeMax; }

    public function isNotApplicable(): bool { return $this->notApplicable; }
    public function setNotApplicable(bool $v): self { $this->notApplicable = $v; return $this; }

    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $v): self { $this->sortOrder = $v; return $this; }

    /**
     * Set the typed value based on the feature's declared type.
     * Clears all other typed columns first — switching types or clearing
     * a value never leaves stale data.
     */
    public function setValueForType(E_EtimFeatureType $type, mixed $value): void
    {
        // Clear all typed columns
        $this->valueCode = null;
        $this->valueCodes = null;
        $this->numericValue = null;
        $this->logicalValue = null;
        $this->rangeMin = null;
        $this->rangeMax = null;

        if ($value === null || $value === '' || $value === []) {
            return;
        }

        match (true) {
            $type === E_EtimFeatureType::Alphanumeric => $this->valueCode = (string) $value,
            $type === E_EtimFeatureType::Logical      => $this->logicalValue = (bool) $value,
            $type === E_EtimFeatureType::Numeric      => $this->numericValue = $this->nullDecimal($value),
            $type === E_EtimFeatureType::Range        => $this->setRange(
                is_array($value) ? ($value['min'] ?? null) : null,
                is_array($value) ? ($value['max'] ?? null) : null,
            ),
            $type === E_EtimFeatureType::Coded        => $this->valueCode = (string) $value,
            $type === E_EtimFeatureType::MultiSelect  => $this->valueCodes = is_array($value) ? array_values(array_map('strval', $value)) : null,
            default => null,
        };
    }

    public function getValueForType(): mixed
    {
        if ($this->notApplicable) { return null; }

        return match ($this->featureType) {
            E_EtimFeatureType::Alphanumeric => $this->valueCode,
            E_EtimFeatureType::Logical      => $this->logicalValue,
            E_EtimFeatureType::Numeric      => $this->numericValue,
            E_EtimFeatureType::Range        => ['min' => $this->rangeMin, 'max' => $this->rangeMax],
            E_EtimFeatureType::Coded        => $this->valueCode,
            E_EtimFeatureType::MultiSelect  => $this->valueCodes ?? [],
        };
    }

    public function isFilled(): bool
    {
        if ($this->notApplicable) { return true; }
        return $this->valueCode !== null
            || ($this->valueCodes !== null && $this->valueCodes !== [])
            || $this->numericValue !== null
            || $this->logicalValue !== null
            || ($this->rangeMin !== null || $this->rangeMax !== null);
    }

    public function setRange(?string $min, ?string $max): void
    {
        $this->rangeMin = $this->nullDecimal($min);
        $this->rangeMax = $this->nullDecimal($max);
        if ($this->rangeMin !== null && $this->rangeMax !== null
            && (float) $this->rangeMin > (float) $this->rangeMax) {
            throw new \DomainException('Range min cannot be greater than max.');
        }
    }

    private function nullDecimal(mixed $v): ?string
    {
        if ($v === null || $v === '') { return null; }
        $v = str_replace(',', '.', (string) $v);
        if (!is_numeric($v)) {
            throw new \DomainException(sprintf('Numeric value expected, got "%s".', $v));
        }
        return $v;
    }

    /** @return Collection<int, M_EtimFeatureTranslation> */
    public function getFeatureTranslations(): Collection { return $this->featureTranslations; }
    public function addFeatureTranslation(M_EtimFeatureTranslation $t): self
    {
        if ($t->getFeature() !== $this) { $t->setFeature($this); }
        if (!$this->featureTranslations->contains($t)) { $this->featureTranslations->add($t); }
        return $this;
    }

    /** @return Collection<int, M_EtimUnitTranslation> */
    public function getUnitTranslations(): Collection { return $this->unitTranslations; }
    public function addUnitTranslation(M_EtimUnitTranslation $t): self
    {
        if ($t->getFeature() !== $this) { $t->setFeature($this); }
        if (!$this->unitTranslations->contains($t)) { $this->unitTranslations->add($t); }
        return $this;
    }

    /** @return Collection<int, M_EtimValueTranslation> */
    public function getValueTranslations(): Collection { return $this->valueTranslations; }
    public function addValueTranslation(M_EtimValueTranslation $t): self
    {
        if ($t->getFeature() !== $this) { $t->setFeature($this); }
        if (!$this->valueTranslations->contains($t)) { $this->valueTranslations->add($t); }
        return $this;
    }

    public function getFeatureDescription(string $language = 'en'): string
    {
        foreach ($this->featureTranslations as $t) {
            if ($t->getLanguage() === $language) { return $t->getDescription(); }
        }
        foreach ($this->featureTranslations as $t) {
            if ($t->getLanguage() === 'en') { return $t->getDescription(); }
        }
        return $this->featureCode;
    }
}