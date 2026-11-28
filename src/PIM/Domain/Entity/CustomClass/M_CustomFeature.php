<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\CustomClass;

use App\PIM\Domain\Enum\CustomClass\E_CustomFeatureType;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\CustomClass\DoctrineCustomFeatureRepository::class)]
#[ORM\Table(name: 'custom_features')]
#[ORM\UniqueConstraint(name: 'uniq_custom_feature_class_code', columns: ['class_id', 'code'])]
#[ORM\Index(name: 'idx_custom_feature_class_order', columns: ['class_id', 'sort_order'])]
class M_CustomFeature
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'feature_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_CustomClassDefinition::class, inversedBy: 'features')]
    #[ORM\JoinColumn(name: 'class_id', referencedColumnName: 'class_id', nullable: false, onDelete: 'CASCADE')]
    private ?M_CustomClassDefinition $customClass = null;
    //code is unique within the class
    #[ORM\Column(name: 'code', type: Types::STRING, length: 100)]
    private string $code = '';

    #[ORM\Column(name: 'type', type: Types::STRING, length: 1, enumType: E_CustomFeatureType::class)]
    private E_CustomFeatureType $type = E_CustomFeatureType::AlphaNumeric;

    /** Unit of measure code, e.g. "V", "W", "mm". Only for numeric / range types. */
    #[ORM\Column(name: 'unit_code', type: Types::STRING, length: 20, nullable: true)]
    private ?string $unitCode = null;

    #[ORM\Column(name: 'sort_order', type: Types::INTEGER, options: ['default' => 0])]
    private int $sortOrder = 0;

    /** Required features must be filled before product can be published. */
    #[ORM\Column(name: 'is_required', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $isRequired = false;

    /** Whether this feature can be used as a filter in the storefront. */
    #[ORM\Column(name: 'is_filterable', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $isFilterable = false;

    /** Whether this feature can be compared between products. */
    #[ORM\Column(name: 'is_comparable', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $isComparable = false;

    /** @var Collection<int, M_CustomFeatureTranslation> */
    #[ORM\OneToMany(
        targetEntity: M_CustomFeatureTranslation::class,
        mappedBy: 'feature',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $translations;

    /** @var Collection<int, M_CustomValue> */
    #[ORM\OneToMany(
        targetEntity: M_CustomValue::class,
        mappedBy: 'feature',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    #[ORM\OrderBy(['sortOrder' => 'ASC', 'id' => 'ASC'])]
    private Collection $values;

    public function __construct()
    {
        $this->translations = new ArrayCollection();
        $this->values = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getCustomClass(): ?M_CustomClassDefinition { return $this->customClass; }
    public function setCustomClass(M_CustomClassDefinition $c): self { $this->customClass = $c; return $this; }

    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self
    {
        $code = strtoupper(trim($code));
        if (!preg_match('/^[A-Z0-9_\-]{1,100}$/', $code)) {
            throw new \DomainException('Feature code must be 1–100 characters: uppercase letters, digits, dash, underscore.');
        }
        $this->code = $code;
        return $this;
    }

    public function getType(): E_CustomFeatureType { return $this->type; }
    public function setType(E_CustomFeatureType $t): self
    {
        $this->type = $t;
        // Clear unit if switching away from a numeric type
        if (!$t->isNumeric() && !$t->isRange()) {
            $this->unitCode = null;
        }
        return $this;
    }

    public function getUnitCode(): ?string { return $this->unitCode; }
    public function setUnitCode(?string $u): self
    {
        if ($u !== null && $u !== '' && mb_strlen($u) > 20) {
            throw new \DomainException('Unit code must be at most 20 characters.');
        }
        $this->unitCode = $u ?: null;
        return $this;
    }

    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $v): self { $this->sortOrder = $v; return $this; }

    public function isRequired(): bool { return $this->isRequired; }
    public function setIsRequired(bool $v): self { $this->isRequired = $v; return $this; }

    public function isFilterable(): bool { return $this->isFilterable; }
    public function setIsFilterable(bool $v): self { $this->isFilterable = $v; return $this; }

    public function isComparable(): bool { return $this->isComparable; }
    public function setIsComparable(bool $v): self { $this->isComparable = $v; return $this; }

    /** @return Collection<int, M_CustomFeatureTranslation> */
    public function getTranslations(): Collection { return $this->translations; }

    public function getTranslationFor(string $language): ?M_CustomFeatureTranslation
    {
        foreach ($this->translations as $t) {
            if ($t->getLanguage() === $language) {
                return $t;
            }
        }
        return null;
    }

    public function addTranslation(M_CustomFeatureTranslation $t): self
    {
        if ($t->getFeature() !== $this) {
            $t->setFeature($this);
        }
        if (!$this->translations->contains($t)) {
            $this->translations->add($t);
        }
        return $this;
    }

    public function removeTranslation(M_CustomFeatureTranslation $t): self
    {
        $this->translations->removeElement($t);
        return $this;
    }

    /** Label in the given language, falling back to English, then the code. */
    public function getLabelFor(string $language): string
    {
        return ($this->getTranslationFor($language)
            ?? $this->getTranslationFor('en')
            ?? $this->translations->first())
            ?->getLabel() ?? $this->code;
    }

    /** @return Collection<int, M_CustomValue> */
    public function getValues(): Collection { return $this->values; }

    public function addValue(M_CustomValue $v): self
    {
        if ($v->getFeature() !== $this) {
            $v->setFeature($this);
        }
        if (!$this->values->contains($v)) {
            $this->values->add($v);
        }
        return $this;
    }

    public function removeValue(M_CustomValue $v): self
    {
        $this->values->removeElement($v);
        return $this;
    }

    public function getValueByCode(string $code): ?M_CustomValue
    {
        foreach ($this->values as $v) {
            if ($v->getCode() === $code) {
                return $v;
            }
        }
        return null;
    }
}