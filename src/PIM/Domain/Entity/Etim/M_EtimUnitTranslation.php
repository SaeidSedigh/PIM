<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Etim;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'etim_unit_translations')]
#[ORM\UniqueConstraint(name: 'uniq_etim_unit_trans_lang', columns: ['feature_id', 'language'])]
class M_EtimUnitTranslation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'translation_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_EtimFeature::class, inversedBy: 'unitTranslations')]
    #[ORM\JoinColumn(name: 'feature_id', referencedColumnName: 'feature_id', nullable: false, onDelete: 'CASCADE')]
    private ?M_EtimFeature $feature = null;

    #[ORM\Column(name: 'language', type: Types::STRING, length: 10)]
    private string $language = 'en';

    #[ORM\Column(name: 'description', type: Types::TEXT)]
    private string $description = '';

    #[ORM\Column(name: 'abbreviation', type: Types::STRING, length: 20, nullable: true)]
    private ?string $abbreviation = null;

    public function getId(): ?int { return $this->id; }
    public function getFeature(): ?M_EtimFeature { return $this->feature; }
    public function setFeature(M_EtimFeature $f): self { $this->feature = $f; return $this; }
    public function getLanguage(): string { return $this->language; }
    public function setLanguage(string $lang): self
    {
        if (!preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $lang)) { throw new \DomainException('Language must be ISO 639-1.'); }
        $this->language = $lang; return $this;
    }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $d): self
    {
        $d = trim($d);
        if ($d === '') { throw new \DomainException('Unit description cannot be empty.'); }
        $this->description = $d; return $this;
    }
    public function getAbbreviation(): ?string { return $this->abbreviation; }
    public function setAbbreviation(?string $a): self { $this->abbreviation = $a !== '' ? $a : null; return $this; }
}