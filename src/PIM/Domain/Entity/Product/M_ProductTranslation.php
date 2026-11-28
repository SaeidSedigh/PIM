<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Product;

use App\PIM\Domain\Enum\Product\E_TranslationStatus;
use App\PIM\Infrastructure\Persistence\Doctrine\Repository\Product\DoctrineProductTranslationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DoctrineProductTranslationRepository::class)]
#[ORM\Table(name: 'product_translations')]
#[ORM\UniqueConstraint(name: 'uniq_product_trans_lang', columns: ['product_id', 'language'])]
#[ORM\Index(name: 'idx_product_trans_lang', columns: ['language'])]
class M_ProductTranslation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'translation_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_Product::class, inversedBy: 'translations')]
    #[ORM\JoinColumn(name: 'product_id', referencedColumnName: 'product_id', nullable: false, onDelete: 'CASCADE')]
    private ?M_Product $product=null;

    #[ORM\Column(name: 'language', type: Types::STRING, length: 10)]
    private string $language = 'en';

    #[ORM\Column(name: 'title', type: Types::STRING, length: 255)]
    private string $title = '';

    #[ORM\Column(name: 'subtitle', type: Types::STRING, length: 255, nullable: true)]
    private ?string $subtitle = null;

    #[ORM\Column(name: 'short_description', type: Types::STRING, length: 500, nullable: true)]
    private ?string $shortDescription = null;

    #[ORM\Column(name: 'long_description', type: Types::TEXT, nullable: true)]
    private ?string $longDescription = null;

    #[ORM\Column(name: 'marketing_text', type: Types::TEXT, nullable: true)]
    private ?string $marketingText = null;

    #[ORM\Column(name: 'web_text', type: Types::TEXT, nullable: true)]
    private ?string $webText = null;

    #[ORM\Column(name: 'translation_status', type: Types::STRING, length: 16, enumType: E_TranslationStatus::class, options: ['default' => 'DRAFT'])]
    private E_TranslationStatus $translationStatus = E_TranslationStatus::Draft;

    public function getId(): ?int { return $this->id; }

    public function getProduct(): ?M_Product { return $this->product; }
    public function setProduct(M_Product $p): self { $this->product = $p; return $this; }

    public function getLanguage(): string { return $this->language; }
    public function setLanguage(string $lang): self
    {
        if (!\App\PIM\Domain\Entity\Product\Language\LanguageList::isValid($lang)) {
            throw new \DomainException('Language must be ISO 639-1 (e.g. "en" or "en-US").');
        }
        $this->language = $lang;
        return $this;
    }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): self
    {
        $title = trim($title);
        if ($title === '' || mb_strlen($title) > 255) {
            throw new \DomainException('Title must be 1–255 characters.');
        }
        $this->title = $title;
        return $this;
    }

    public function getSubtitle(): ?string { return $this->subtitle; }
    public function setSubtitle(?string $v): self
    {
        if ($v !== null && mb_strlen($v) > 255) {
            throw new \DomainException('Subtitle must be at most 255 characters.');
        }
        $this->subtitle = $v ?: null;
        return $this;
    }

    public function getShortDescription(): ?string { return $this->shortDescription; }
    public function setShortDescription(?string $v): self
    {
        if ($v !== null && mb_strlen($v) > 500) {
            throw new \DomainException('Short description must be at most 500 characters.');
        }
        $this->shortDescription = $v ?: null;
        return $this;
    }

    public function getLongDescription(): ?string { return $this->longDescription; }
    public function setLongDescription(?string $v): self { $this->longDescription = $v ?: null; return $this; }

    public function getMarketingText(): ?string { return $this->marketingText; }
    public function setMarketingText(?string $v): self { $this->marketingText = $v ?: null; return $this; }

    public function getWebText(): ?string { return $this->webText; }
    public function setWebText(?string $v): self { $this->webText = $v ?: null; return $this; }

    public function getTranslationStatus(): E_TranslationStatus { return $this->translationStatus; }
    public function setTranslationStatus(E_TranslationStatus $s): self { $this->translationStatus = $s; return $this; }
}