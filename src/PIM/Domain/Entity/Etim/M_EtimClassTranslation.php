<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Etim;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'etim_class_translations')]
#[ORM\UniqueConstraint(name: 'uniq_etim_class_trans_lang', columns: ['etim_id', 'language'])]
class M_EtimClassTranslation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'translation_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_EtimClass::class, inversedBy: 'classTranslations')]
    #[ORM\JoinColumn(name: 'etim_id', referencedColumnName: 'etim_id', nullable: false, onDelete: 'CASCADE')]
    private ?M_EtimClass $etimClass = null;

    #[ORM\Column(name: 'language', type: Types::STRING, length: 10)]
    private string $language = 'en';

    #[ORM\Column(name: 'description', type: Types::TEXT)]
    private string $description = '';

    public function getId(): ?int { return $this->id; }

    public function getEtimClass(): ?M_EtimClass { return $this->etimClass; }
    public function setEtimClass(M_EtimClass $c): self { $this->etimClass = $c; return $this; }

    public function getLanguage(): string { return $this->language; }
    public function setLanguage(string $lang): self
    {
        if (!preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $lang)) {
            throw new \DomainException('Language must be ISO 639-1.');
        }
        $this->language = $lang;
        return $this;
    }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $d): self
    {
        $d = trim($d);
        if ($d === '') { throw new \DomainException('Description cannot be empty.'); }
        $this->description = $d;
        return $this;
    }
}