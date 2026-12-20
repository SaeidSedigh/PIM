<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Product;

use App\PIM\Domain\Entity\Category\M_Category;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'product_categories')]
#[ORM\UniqueConstraint(name: 'uniq_product_category', columns: ['product_id', 'category_id'])]
#[ORM\Index(name: 'idx_product_category_primary', columns: ['product_id', 'is_primary'])]
class M_ProductCategory
{
    // #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'product_category_id', type: Types::BIGINT)]
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'product_category_id')]
    private ?int $id = null;

    // #[ORM\ManyToOne(targetEntity: M_Product::class, inversedBy: 'categoryLinks')]
    // #[ORM\JoinColumn(name: 'product_id', referencedColumnName: 'product_id', nullable: false, onDelete: 'CASCADE')]
    #[ORM\ManyToOne(targetEntity: M_Product::class, inversedBy: 'categoryLinks')]
    #[ORM\JoinColumn(name: 'product_id', referencedColumnName: 'product_id', nullable: false)]
    private M_Product $product;

    // #[ORM\ManyToOne(targetEntity: M_Category::class)]
    // #[ORM\JoinColumn(name: 'category_id', referencedColumnName: 'category_id', nullable: false, onDelete: 'RESTRICT')]
    #[ORM\ManyToOne(targetEntity: M_Category::class)]
    #[ORM\JoinColumn(name: 'category_id', referencedColumnName: 'category_id', nullable: false)]
    private M_Category $category;

    #[ORM\Column(name: 'is_primary', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $isPrimary = false;

    #[ORM\Column(name: 'sort_order', type: Types::INTEGER, options: ['default' => 0])]
    private int $sortOrder = 0;

    public function getId(): ?int { return $this->id; }

    public function getProduct(): M_Product { return $this->product; }
    public function setProduct(M_Product $p): self { $this->product = $p; return $this; }

    public function getCategory(): M_Category { return $this->category; }
    public function setCategory(M_Category $c): self { $this->category = $c; return $this; }

    public function isPrimary(): bool { return $this->isPrimary; }
    public function setIsPrimary(bool $v): self { $this->isPrimary = $v; return $this; }

    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $v): self { $this->sortOrder = $v; return $this; }
}