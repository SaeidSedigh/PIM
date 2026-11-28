<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Etim;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'etim_value_translations')]
#[ORM\UniqueConstraint(name: 'uniq_etim_value_trans_lang', columns: ['feature_id', 'language', 'value_code'])]
class M_EtimValueTranslation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'translation_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_EtimFeature::class, inversedBy: 'valueTranslations')]
    #[ORM\JoinColumn(name: 'feature_id', referencedColumnName: 'feature_id', nullable: false, onDelete: 'CASCADE')]
    private M_EtimFeature $feature;

    #[ORM\Column(name: 'language', type: Types::STRING, length: 10)]
    private string $language = 'en';

    /** The ETIM coded value this translation describes (e.g. "EV000123"). */
    #[ORM\Column(name: 'value_code', type: Types::STRING, length: 50)]
    private string $valueCode = '';

    #[ORM\Column(name: 'description', type: Types::TEXT)]
    private string $description = '';

    public function getId(): ?int { return $this->id; }
    public function getFeature(): M_EtimFeature { return $this->feature; }
    public function setFeature(M_EtimFeature $f): self { $this->feature = $f; return $this; }
    public function getLanguage(): string { return $this->language; }
    public function setLanguage(string $lang): self
    {
        if (!preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $lang)) { throw new \DomainException('Language must be ISO 639-1.'); }
        $this->language = $lang; return $this;
    }
    public function getValueCode(): string { return $this->valueCode; }
    public function setValueCode(string $v): self
    {
        $v = strtoupper(trim($v));
        if ($v === '' || strlen($v) > 50) { throw new \DomainException('Value code must be 1–50 characters.'); }
        $this->valueCode = $v; return $this;
    }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $d): self
    {
        $d = trim($d);
        if ($d === '') { throw new \DomainException('Value description cannot be empty.'); }
        $this->description = $d; return $this;
    }
}