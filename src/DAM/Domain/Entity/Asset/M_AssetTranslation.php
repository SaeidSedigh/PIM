<?php

declare(strict_types=1);

namespace App\DAM\Domain\Entity\Asset;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'asset_translations')]
#[ORM\UniqueConstraint(name: 'uniq_asset_trans_lang', columns: ['asset_id', 'language'])]
class M_AssetTranslation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'asset_translation_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_Asset::class, inversedBy: 'translations')]
    #[ORM\JoinColumn(name: 'asset_id', referencedColumnName: 'asset_id', nullable: false, onDelete: 'CASCADE')]
    private ?M_Asset $asset = null;

    #[ORM\Column(name: 'language', type: Types::STRING, length: 10)]
    private string $language = 'en';

    #[ORM\Column(name: 'alt_text', type: Types::STRING, length: 255, nullable: true)]
    private ?string $altText = null;

    #[ORM\Column(name: 'title', type: Types::STRING, length: 255, nullable: true)]
    private ?string $title = null;

    #[ORM\Column(name: 'description', type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    public function getId(): ?int { return $this->id; }

    public function getAsset(): ?M_Asset { return $this->asset; }
    public function setAsset(M_Asset $a): self { $this->asset = $a; return $this; }

    public function getLanguage(): string { return $this->language; }
    public function setLanguage(string $lang): self
    {
        if (!preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $lang)) {
            throw new \DomainException('Language must be ISO 639-1 (e.g. "en" or "en-US").');
        }
        $this->language = $lang;
        return $this;
    }

    public function getAltText(): ?string { return $this->altText; }
    public function setAltText(?string $v): self
    {
        if ($v !== null && mb_strlen($v) > 255) {
            throw new \DomainException('Alt text must be at most 255 characters.');
        }
        $this->altText = $v ?: null;
        return $this;
    }

    public function getTitle(): ?string { return $this->title; }
    public function setTitle(?string $v): self { $this->title = $v ?: null; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $v): self { $this->description = $v ?: null; return $this; }
}