<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Category;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'category_translations')]
#[ORM\UniqueConstraint(name: 'uniq_cat_trans_cat_lang', columns: ['category_id', 'language'])]
#[ORM\Index(name: 'idx_cat_trans_slug', columns: ['slug'])]
class M_CategoryTranslation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'category_translation_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_Category::class, inversedBy: 'translations')]
    #[ORM\JoinColumn(name: 'category_id', referencedColumnName: 'category_id', nullable: false, onDelete: 'CASCADE')]
    private ?M_Category $category = null;

    #[ORM\Column(name: 'language', type: Types::STRING, length: 10)]
    private string $language = 'en';

    #[ORM\Column(name: 'name', type: Types::STRING, length: 255)]
    private string $name = '';

    #[ORM\Column(name: 'slug', type: Types::STRING, length: 255)]
    private string $slug = '';

    #[ORM\Column(name: 'description', type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(name: 'meta_title', type: Types::STRING, length: 255, nullable: true)]
    private ?string $metaTitle = null;

    #[ORM\Column(name: 'meta_description', type: Types::TEXT, nullable: true)]
    private ?string $metaDescription = null;

    public function getId(): ?int { return $this->id; }

    public function getCategory(): ?M_Category { return $this->category; }
    public function setCategory(M_Category $c): self { $this->category = $c; return $this; }

    public function getLanguage(): string { return $this->language; }
    public function setLanguage(string $lang): self
    {
        if (!preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $lang)) {
            throw new \DomainException('Language must be ISO 639-1 (e.g. "en" or "en-US").');
        }
        $this->language = $lang;
        return $this;
    }

    public function getName(): string { return $this->name; }
    public function setName(string $name): self
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 255) {
            throw new \DomainException('Category translation name must be 1–255 characters.');
        }
        $this->name = $name;
        if ($this->slug === '') {
            $this->slug = self::slugify($name);
        }
        return $this;
    }

    public function getSlug(): string { return $this->slug; }
    public function setSlug(string $slug): self
    {
        $slug = strtolower(trim($slug));
        if (!preg_match('/^[a-z0-9\-]+$/', $slug)) {
            throw new \DomainException('Slug must be lowercase alphanumeric with dashes.');
        }
        $this->slug = $slug;
        return $this;
    }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $d): self { $this->description = $d ?: null; return $this; }

    public function getMetaTitle(): ?string { return $this->metaTitle; }
    public function setMetaTitle(?string $t): self { $this->metaTitle = $t ?: null; return $this; }

    public function getMetaDescription(): ?string { return $this->metaDescription; }
    public function setMetaDescription(?string $d): self { $this->metaDescription = $d ?: null; return $this; }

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
        return $text !== '' ? $text : 'category';
    }
}