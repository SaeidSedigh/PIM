<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\CustomClass;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'custom_value_translations')]
#[ORM\UniqueConstraint(name: 'uniq_custom_value_trans_lang', columns: ['value_id', 'language'])]
class M_CustomValueTranslation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'translation_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_CustomValue::class, inversedBy: 'translations')]
    #[ORM\JoinColumn(name: 'value_id', referencedColumnName: 'value_id', nullable: false, onDelete: 'CASCADE')]
    private ?M_CustomValue $value = null;

    #[ORM\Column(name: 'language', type: Types::STRING, length: 10)]
    private string $language = 'en';

    #[ORM\Column(name: 'label', type: Types::STRING, length: 255)]
    private string $label = '';

    public function getId(): ?int { return $this->id; }

    public function getValue(): ?M_CustomValue { return $this->value; }
    public function setValue(M_CustomValue $v): self { $this->value = $v; return $this; }

    public function getLanguage(): string { return $this->language; }
    public function setLanguage(string $lang): self
    {
        if (!preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $lang)) {
            throw new \DomainException('Language must be ISO 639-1.');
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
}