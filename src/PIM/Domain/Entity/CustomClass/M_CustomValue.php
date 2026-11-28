<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\CustomClass;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\CustomClass\DoctrineCustomValueRepository::class)]
#[ORM\Table(name: 'custom_values')]
#[ORM\UniqueConstraint(name: 'uniq_custom_value_feature_code', columns: ['feature_id', 'code'])]
class M_CustomValue
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'value_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_CustomFeature::class, inversedBy: 'values')]
    #[ORM\JoinColumn(name: 'feature_id', referencedColumnName: 'feature_id', nullable: false, onDelete: 'CASCADE')]
    private ?M_CustomFeature $feature = null;

    #[ORM\Column(name: 'code', type: Types::STRING, length: 100)]
    private string $code = '';

    #[ORM\Column(name: 'sort_order', type: Types::INTEGER, options: ['default' => 0])]
    private int $sortOrder = 0;

    /** @var Collection<int, M_CustomValueTranslation> */
    #[ORM\OneToMany(
        targetEntity: M_CustomValueTranslation::class,
        mappedBy: 'value',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $translations;

    public function __construct()
    {
        $this->translations = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getFeature(): ?M_CustomFeature { return $this->feature; }
    public function setFeature(M_CustomFeature $f): self { $this->feature = $f; return $this; }

    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self
    {
        $code = trim($code);
        if ($code === '' || mb_strlen($code) > 100) {
            throw new \DomainException('Value code must be 1–100 characters.');
        }
        $this->code = $code;
        return $this;
    }

    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $v): self { $this->sortOrder = $v; return $this; }

    /** @return Collection<int, M_CustomValueTranslation> */
    public function getTranslations(): Collection { return $this->translations; }

    public function getTranslationFor(string $language): ?M_CustomValueTranslation
    {
        foreach ($this->translations as $t) {
            if ($t->getLanguage() === $language) {
                return $t;
            }
        }
        return null;
    }

    public function addTranslation(M_CustomValueTranslation $t): self
    {
        if ($t->getValue() !== $this) {
            $t->setValue($this);
        }
        if (!$this->translations->contains($t)) {
            $this->translations->add($t);
        }
        return $this;
    }

    /** Display label in the given language, falling back to English then code. */
    public function getLabelFor(string $language): string
    {
        return ($this->getTranslationFor($language)
            ?? $this->getTranslationFor('en')
            ?? $this->translations->first())
            ?->getLabel() ?? $this->code;
    }
}