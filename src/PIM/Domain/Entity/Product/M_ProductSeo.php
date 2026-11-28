<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Product;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\DoctrineProductSeoRepository::class)]
#[ORM\Table(name: 'product_seo')]
#[ORM\UniqueConstraint(name: 'uniq_product_seo_lang', columns: ['product_id', 'language'])]
#[ORM\Index(name: 'idx_product_seo_slug', columns: ['slug'])]
class M_ProductSeo
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'seo_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_Product::class, inversedBy: 'seos')]
    #[ORM\JoinColumn(name: 'product_id', referencedColumnName: 'product_id', nullable: false, onDelete: 'CASCADE')]
    private ?M_Product $product = null;

    #[ORM\Column(name: 'language', type: Types::STRING, length: 10)]
    private string $language = 'en';

    #[ORM\Column(name: 'slug', type: Types::STRING, length: 255)]
    private string $slug = '';

    #[ORM\Column(name: 'seo_title', type: Types::STRING, length: 255, nullable: true)]
    private ?string $seoTitle = null;

    #[ORM\Column(name: 'seo_description', type: Types::TEXT, nullable: true)]
    private ?string $seoDescription = null;

    #[ORM\Column(name: 'seo_keywords', type: Types::TEXT, nullable: true)]
    private ?string $seoKeywords = null;

    public function getId(): ?int { return $this->id; }

    public function getProduct(): ?M_Product { return $this->product; }
    public function setProduct(M_Product $p): self { $this->product = $p; return $this; }

    public function getLanguage(): string { return $this->language; }
    public function setLanguage(string $lang): self
    {
        if (!\App\PIM\Domain\Entity\Product\Language\LanguageList::isValid($lang)) {
            throw new \DomainException('Language must be ISO 639-1.');
        }
        $this->language = $lang;
        return $this;
    }

    public function getSlug(): string { return $this->slug; }
    public function setSlug(string $slug): self
    {
        $slug = strtolower(trim($slug));
        if ($slug === '' || !preg_match('/^[a-z0-9\-]+$/', $slug) || strlen($slug) > 255) {
            throw new \DomainException('Slug must be lowercase alphanumeric with dashes, 1–255 characters.');
        }
        $this->slug = $slug;
        return $this;
    }

    public function getSeoTitle(): ?string { return $this->seoTitle; }
    public function setSeoTitle(?string $v): self
    {
        if ($v !== null && mb_strlen($v) > 255) {
            throw new \DomainException('SEO title must be at most 255 characters.');
        }
        $this->seoTitle = $v ?: null;
        return $this;
    }

    public function getSeoDescription(): ?string { return $this->seoDescription; }
    public function setSeoDescription(?string $v): self { $this->seoDescription = $v ?: null; return $this; }

    public function getSeoKeywords(): ?string { return $this->seoKeywords; }
    public function setSeoKeywords(?string $v): self { $this->seoKeywords = $v ?: null; return $this; }

    public static function slugify(string $text): string
    {
        $text = mb_strtolower($text);
        if (function_exists('iconv')) {
            $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            if ($ascii !== false) {
                $text = $ascii;
            }
        }
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        $text = trim($text, '-');
        return $text !== '' ? substr($text, 0, 255) : 'product';
    }
}