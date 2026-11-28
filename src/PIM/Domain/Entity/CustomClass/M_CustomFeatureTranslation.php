<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\CustomClass;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'custom_feature_translations')]
#[ORM\UniqueConstraint(name: 'uniq_custom_feature_trans_lang', columns: ['feature_id', 'language'])]
class M_CustomFeatureTranslation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'translation_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_CustomFeature::class, inversedBy: 'translations')]
    #[ORM\JoinColumn(name: 'feature_id', referencedColumnName: 'feature_id', nullable: false, onDelete: 'CASCADE')]
    private ?M_CustomFeature $feature = null;

    #[ORM\Column(name: 'language', type: Types::STRING, length: 10)]
    private string $language = 'en';

    #[ORM\Column(name: 'label', type: Types::STRING, length: 255)]
    private string $label = '';

    #[ORM\Column(name: 'help_text', type: Types::STRING, length: 500, nullable: true)]
    private ?string $helpText = null;

    public function getId(): ?int { return $this->id; }

    public function getFeature(): ?M_CustomFeature { return $this->feature; }
    public function setFeature(M_CustomFeature $f): self { $this->feature = $f; return $this; }

    public function getLanguage(): string { return $this->language; }
    public function setLanguage(string $lang): self
    {
        if (!preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $lang)) {
            throw new \DomainException('Language must be ISO 639-1 (e.g. "en" or "en-US").');
        }
        $this->language = $lang;
        return $this;
    }

    public function getLabel(): string { return $this->label; }
    public function setLabel(string $label): self
    {
        $label = trim($label);
        if ($label === '' || mb_strlen($label) > 255) {
            throw new \DomainException('Label must be 1–255 characters.');
        }
        $this->label = $label;
        return $this;
    }

    public function getHelpText(): ?string { return $this->helpText; }
    public function setHelpText(?string $v): self
    {
        if ($v !== null && mb_strlen($v) > 500) {
            throw new \DomainException('Help text must be at most 500 characters.');
        }
        $this->helpText = $v ?: null;
        return $this;
    }
}