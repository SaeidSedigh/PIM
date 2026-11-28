<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\CustomClass;

use App\PIM\Domain\Enum\CustomClass\E_CustomFeatureType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\CustomClass\DoctrineCustomFeatureValueRepository::class)]
#[ORM\Table(name: 'custom_feature_values')]
#[ORM\UniqueConstraint(name: 'uniq_custom_fv_attachment_feature', columns: ['attachment_id', 'feature_id'])]
#[ORM\Index(name: 'idx_custom_fv_feature', columns: ['feature_id'])]
#[ORM\Index(name: 'idx_custom_fv_coded_value', columns: ['coded_value_id'])]
class M_CustomFeatureValue
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'value_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_CustomClassAttachment::class, inversedBy: 'values')]
    #[ORM\JoinColumn(name: 'attachment_id', referencedColumnName: 'attachment_id', nullable: false, onDelete: 'CASCADE')]
    private ?M_CustomClassAttachment $attachment=null;

    #[ORM\ManyToOne(targetEntity: M_CustomFeature::class)]
    #[ORM\JoinColumn(name: 'feature_id', referencedColumnName: 'feature_id', nullable: false, onDelete: 'RESTRICT')]
    private M_CustomFeature $feature;

    /**
     * Single coded value (A type). Null for all other types.
     * FK set null on delete so historical values survive coded-value cleanup.
     */
    #[ORM\ManyToOne(targetEntity: M_CustomValue::class)]
    #[ORM\JoinColumn(name: 'coded_value_id', referencedColumnName: 'value_id', nullable: true, onDelete: 'SET NULL')]
    private ?M_CustomValue $codedValue = null;

    /**
     * Multi-select (M type). JSON array of custom_values.value_id integers.
     * Not a FK — validated at write time. This is a deliberate deviation from
     * the diagram, which has no join table for many-to-many coded values.
     * @var int[]|null
     */
    #[ORM\Column(name: 'coded_value_ids', type: Types::JSON, nullable: true)]
    private ?array $codedValueIds = null;

    #[ORM\Column(name: 'text_value', type: Types::STRING, length: 500, nullable: true)]
    private ?string $textValue = null;

    #[ORM\Column(name: 'big_text_value', type: Types::TEXT, nullable: true)]
    private ?string $bigTextValue = null;

    #[ORM\Column(name: 'numeric_value', type: Types::DECIMAL, precision: 18, scale: 6, nullable: true)]
    private ?string $numericValue = null;

    #[ORM\Column(name: 'logical_value', type: Types::BOOLEAN, nullable: true)]
    private ?bool $logicalValue = null;

    #[ORM\Column(name: 'range_min', type: Types::DECIMAL, precision: 18, scale: 6, nullable: true)]
    private ?string $rangeMin = null;

    #[ORM\Column(name: 'range_max', type: Types::DECIMAL, precision: 18, scale: 6, nullable: true)]
    private ?string $rangeMax = null;

    #[ORM\Column(name: 'date_value', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateValue = null;

    /** Explicit "not applicable" — different from "unfilled". */
    #[ORM\Column(name: 'not_applicable', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $notApplicable = false;

    public function getId(): ?int { return $this->id; }

    public function getAttachment(): ?M_CustomClassAttachment { return $this->attachment; }
    public function setAttachment(M_CustomClassAttachment $a): self { $this->attachment = $a; return $this; }

    public function getFeature(): M_CustomFeature { return $this->feature; }
    public function setFeature(M_CustomFeature $f): self { $this->feature = $f; return $this; }

    public function getCodedValue(): ?M_CustomValue { return $this->codedValue; }
    public function setCodedValue(?M_CustomValue $v): self
    {
        if ($v !== null && $v->getFeature()->getId() !== $this->feature->getId()) {
            throw new \DomainException('Coded value does not belong to this feature.');
        }
        $this->codedValue = $v;
        return $this;
    }

    /** @return int[] */
    public function getCodedValueIds(): array
    {
        return $this->codedValueIds ?? [];
    }

    /** @param int[] $ids */
    public function setCodedValueIds(array $ids): self
    {
        $allowed = [];
        foreach ($this->feature->getValues() as $v) {
            $allowed[] = (int) $v->getId();
        }
        foreach ($ids as $id) {
            if (!in_array((int) $id, $allowed, true)) {
                throw new \DomainException(sprintf('Coded value id %d is not valid for this feature.', $id));
            }
        }
        $this->codedValueIds = array_values(array_map('intval', $ids)) ?: null;
        return $this;
    }

    public function getTextValue(): ?string { return $this->textValue; }
    public function setTextValue(?string $v): self
    {
        if ($v !== null && mb_strlen($v) > 500) {
            throw new \DomainException('Text value must be at most 500 characters.');
        }
        $this->textValue = $v ?: null;
        return $this;
    }

    public function getBigTextValue(): ?string { return $this->bigTextValue; }
    public function setBigTextValue(?string $v): self { $this->bigTextValue = $v ?: null; return $this; }

    public function getNumericValue(): ?string { return $this->numericValue; }
    public function setNumericValue(?string $v): self
    {
        if ($v !== null && $v !== '') {
            $v = str_replace(',', '.', $v);
            if (!is_numeric($v)) {
                throw new \DomainException(sprintf('Numeric value expected, got "%s".', $v));
            }
            $this->numericValue = $v;
        } else {
            $this->numericValue = null;
        }
        return $this;
    }

    public function getLogicalValue(): ?bool { return $this->logicalValue; }
    public function setLogicalValue(?bool $v): self { $this->logicalValue = $v; return $this; }

    public function getRangeMin(): ?string { return $this->rangeMin; }
    public function getRangeMax(): ?string { return $this->rangeMax; }
    public function setRange(?string $min, ?string $max): self
    {
        $this->rangeMin = $this->nullDecimal($min);
        $this->rangeMax = $this->nullDecimal($max);
        if ($this->rangeMin !== null && $this->rangeMax !== null
            && (float) $this->rangeMin > (float) $this->rangeMax) {
            throw new \DomainException('Range min cannot be greater than range max.');
        }
        return $this;
    }

    public function getDateValue(): ?\DateTimeImmutable { return $this->dateValue; }
    public function setDateValue(?\DateTimeImmutable $d): self { $this->dateValue = $d; return $this; }

    public function isNotApplicable(): bool { return $this->notApplicable; }
    public function setNotApplicable(bool $v): self { $this->notApplicable = $v; return $this; }

    /**
     * Whether this value has been explicitly filled with any data.
     * "Not applicable" counts as filled — it is an explicit choice.
     */
    public function isFilled(): bool
    {
        if ($this->notApplicable) {
            return true;
        }
        return $this->codedValue !== null
            || ($this->codedValueIds !== null && $this->codedValueIds !== [])
            || $this->textValue !== null
            || $this->bigTextValue !== null
            || $this->numericValue !== null
            || $this->logicalValue !== null
            || ($this->rangeMin !== null || $this->rangeMax !== null)
            || $this->dateValue !== null;
    }

    /**
     * Set the appropriate column based on the feature's declared type.
     * Clears all other columns to avoid stale data if the type changes later.
     *
     * @param mixed $value Depends on type:
     *   A  → string|null (short text)
     *   T  → string|null (long text)
     *   B  → string|null (big text)
     *   N  → numeric|string|null
     *   I  → numeric|string|null
     *   L  → bool|null
     *   R  → ['min' => ?, 'max' => ?]|null
     *   D  → \DateTimeImmutable|string('Y-m-d')|null
     *   M  → int[]|null
     */
    public function setValueForType(E_CustomFeatureType $type, mixed $value): void
    {
        $this->clearAllValues();

        if ($value === null || $value === '') {
            return;
        }

        match (true) {
            $type === E_CustomFeatureType::AlphaNumeric => $this->setTextValue((string) $value),
            $type === E_CustomFeatureType::Text         => $this->setTextValue((string) $value),
            $type === E_CustomFeatureType::BigText      => $this->setBigTextValue((string) $value),
            $type === E_CustomFeatureType::Numeric      => $this->setNumericValue((string) $value),
            $type === E_CustomFeatureType::Interval     => $this->setNumericValue((string) $value),
            $type === E_CustomFeatureType::Logical      => $this->setLogicalValue((bool) $value),
            $type === E_CustomFeatureType::Date         => $this->setDateValue(
                $value instanceof \DateTimeImmutable
                    ? $value
                    : new \DateTimeImmutable((string) $value),
            ),
            $type === E_CustomFeatureType::Range        => $this->setRange(
                is_array($value) ? ($value['min'] ?? null) : null,
                is_array($value) ? ($value['max'] ?? null) : null,
            ),
            $type === E_CustomFeatureType::MultiSelect  => $this->setCodedValueIds(
                is_array($value) ? array_map('intval', $value) : [],
            ),
            default => throw new \DomainException('Unsupported feature type for setValueForType().'),
        };
    }

    /**
     * Read the typed value back as a mixed payload matching setValueForType().
     */
    public function getValueForType(E_CustomFeatureType $type): mixed
    {
        if ($this->notApplicable) {
            return null;
        }

        return match (true) {
            $type === E_CustomFeatureType::AlphaNumeric,
            $type === E_CustomFeatureType::Text         => $this->textValue,
            $type === E_CustomFeatureType::BigText      => $this->bigTextValue,
            $type === E_CustomFeatureType::Numeric,
            $type === E_CustomFeatureType::Interval     => $this->numericValue,
            $type === E_CustomFeatureType::Logical      => $this->logicalValue,
            $type === E_CustomFeatureType::Date         => $this->dateValue?->format('Y-m-d'),
            $type === E_CustomFeatureType::Range        => [
                'min' => $this->rangeMin,
                'max' => $this->rangeMax,
            ],
            $type === E_CustomFeatureType::MultiSelect  => $this->getCodedValueIds(),
            default => null,
        };
    }

    private function clearAllValues(): void
    {
        $this->codedValue = null;
        $this->codedValueIds = null;
        $this->textValue = null;
        $this->bigTextValue = null;
        $this->numericValue = null;
        $this->logicalValue = null;
        $this->rangeMin = null;
        $this->rangeMax = null;
        $this->dateValue = null;
        $this->notApplicable = false;
    }

    private function nullDecimal(?string $v): ?string
    {
        if ($v === null || $v === '') { return null; }
        $v = str_replace(',', '.', $v);
        if (!is_numeric($v)) {
            throw new \DomainException(sprintf('Numeric value expected, got "%s".', $v));
        }
        return $v;
    }
}