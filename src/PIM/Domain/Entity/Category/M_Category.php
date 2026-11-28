<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Category;

use App\Domain\Workstation\Entity\M_Workstation;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\DoctrineCategoryRepository::class)]
#[ORM\Table(name: 'categories')]
#[ORM\UniqueConstraint(name: 'uniq_category_ws_code', columns: ['owning_workstation_id', 'code'])]
#[ORM\Index(name: 'idx_category_ws_path', columns: ['owning_workstation_id', 'path'])]
#[ORM\Index(name: 'idx_category_parent', columns: ['parent_id'])]
class M_Category
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'category_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_Workstation::class)]
    #[ORM\JoinColumn(name: 'owning_workstation_id', referencedColumnName: 'workstation_id', nullable: false, onDelete: 'CASCADE')]
    private M_Workstation $owningWorkstation;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'children')]
    #[ORM\JoinColumn(name: 'parent_id', referencedColumnName: 'category_id', nullable: true, onDelete: 'RESTRICT')]
    private ?self $parent = null;

    /** @var Collection<int, self> */
    #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'parent')]
    private Collection $children;

    /** @var Collection<int, M_CategoryTranslation> */
    #[ORM\OneToMany(
        targetEntity: M_CategoryTranslation::class,
        mappedBy: 'category',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $translations;

    /** Materialized path e.g. "/1/5/12/" — last segment is this category's own id. */
    #[ORM\Column(name: 'path', type: Types::STRING, length: 700)]
    private string $path = '';

    #[ORM\Column(name: 'depth', type: Types::SMALLINT)]
    private int $depth = 0;

    #[ORM\Column(name: 'code', type: Types::STRING, length: 100)]
    private string $code = '';

    #[ORM\Column(name: 'sort_order', type: Types::INTEGER, options: ['default' => 0])]
    private int $sortOrder = 0;

    #[ORM\Column(name: 'is_active', type: Types::BOOLEAN, options: ['default' => true])]
    private bool $isActive = true;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->children = new ArrayCollection();
        $this->translations = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getOwningWorkstation(): M_Workstation { return $this->owningWorkstation; }
    public function assignOwningWorkstation(M_Workstation $ws): self
    {
        $this->owningWorkstation = $ws;
        return $this;
    }

    public function getParent(): ?self { return $this->parent; }
    public function getPath(): string { return $this->path; }
    public function getDepth(): int { return $this->depth; }

    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self
    {
        $code = strtoupper(trim($code));
        if (!preg_match('/^[A-Z0-9_\-]{1,100}$/', $code)) {
            throw new \DomainException('Category code must be 1–100 characters: uppercase letters, digits, dash, underscore.');
        }
        $this->code = $code;
        return $this;
    }

    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $order): self { $this->sortOrder = $order; return $this; }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $v): self { $this->isActive = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    /** @return Collection<int, M_CategoryTranslation> */
    public function getTranslations(): Collection { return $this->translations; }

    public function addTranslation(M_CategoryTranslation $t): self
    {
        if ($t->getCategory() !== $this) {
            $t->setCategory($this);
        }
        if (!$this->translations->contains($t)) {
            $this->translations->add($t);
        }
        return $this;
    }

    public function removeTranslation(M_CategoryTranslation $t): self
    {
        $this->translations->removeElement($t);
        return $this;
    }

    public function getTranslationFor(string $language): ?M_CategoryTranslation
    {
        foreach ($this->translations as $t) {
            if ($t->getLanguage() === $language) {
                return $t;
            }
        }
        return null;
    }

    /**
     * Make this category a root (no parent). Requires a flushed ID.
     */
    public function makeRoot(): self
    {
        if ($this->id === null) {
            throw new \LogicException('Cannot compute path before flush.');
        }
        $this->parent = null;
        $this->depth = 0;
        $this->path = sprintf('/%d/', $this->id);
        return $this;
    }

    /**
     * Attach under a parent in the same workstation, rejecting cycles.
     * Requires a flushed ID.
     */
    public function attachTo(M_Category $parent): self
    {
        if ($this->id === null) {
            throw new \LogicException('Cannot compute path before flush.');
        }
        if ($parent->getId() === $this->id) {
            throw new \DomainException('A category cannot be its own parent.');
        }
        if ($parent->getOwningWorkstation()->getId() !== $this->owningWorkstation->getId()) {
            throw new \DomainException('Cannot move a category across workstations.');
        }
        if ($parent) {
            // Cycle check: parent must not be a descendant of this category
            if (str_starts_with($parent->getPath(), $this->path)) {
                throw new \DomainException('Cannot move a category under one of its own descendants.');
            }
        }
        

        $this->parent = $parent;
        $this->depth = $parent->depth + 1;
        $this->path = $parent->path . $this->id . '/';
        return $this;
    }

    /**
     * Used by the Move handler on each descendant after the parent's path changes.
     * Not for controller use.
     */
    public function replacePathPrefix(string $oldPrefix, string $newPrefix): self
    {
        if (!str_starts_with($this->path, $oldPrefix)) {
            return $this;
        }
        $this->path = $newPrefix . substr($this->path, strlen($oldPrefix));
        return $this;
    }
}