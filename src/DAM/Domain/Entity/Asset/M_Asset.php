<?php

declare(strict_types=1);

namespace App\DAM\Domain\Entity\Asset;

use App\DAM\Domain\Enum\Asset\E_AssetSourceType;
use App\DAM\Domain\Enum\Asset\E_AssetType;
use App\PIM\Domain\Entity\Product\M_Product;
use App\Domain\Workstation\Entity\M_Workstation;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\DAM\Infrastructure\Persistence\Doctrine\Repository\DoctrineAssetRepository::class)]
#[ORM\Table(name: 'assets')]
#[ORM\Index(name: 'idx_asset_ws', columns: ['owning_workstation_id'])]
#[ORM\Index(name: 'idx_asset_product', columns: ['product_id'])]
#[ORM\Index(name: 'idx_asset_product_primary', columns: ['product_id', 'is_primary'])]
class M_Asset
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'asset_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_Workstation::class)]
    #[ORM\JoinColumn(name: 'owning_workstation_id', referencedColumnName: 'workstation_id', nullable: false, onDelete: 'CASCADE')]
    private M_Workstation $owningWorkstation;

    /**
     * For MVP: assets are owned by products only.
     * When trade items ship, add `trade_item_id` + CHECK constraint
     * (per Decision D3 — two nullable FKs, exactly one non-null).
     */
    #[ORM\ManyToOne(targetEntity: M_Product::class, inversedBy: 'assets')]
    #[ORM\JoinColumn(name: 'product_id', referencedColumnName: 'product_id', nullable: true, onDelete: 'CASCADE')]
    private ?M_Product $product = null;

    #[ORM\Column(name: 'type_code', type: Types::STRING, length: 16, enumType: E_AssetType::class)]
    private E_AssetType $type = E_AssetType::Image;

    #[ORM\Column(name: 'source_type', type: Types::STRING, length: 8, enumType: E_AssetSourceType::class)]
    private E_AssetSourceType $sourceType = E_AssetSourceType::Url;

    #[ORM\Column(name: 'source_url', type: Types::STRING, length: 2048, nullable: true)]
    private ?string $sourceUrl = null;

    #[ORM\Column(name: 'file_uuid', type: Types::STRING, length: 64, nullable: true)]
    private ?string $fileUuid = null;

    #[ORM\Column(name: 'mime_type', type: Types::STRING, length: 100, nullable: true)]
    private ?string $mimeType = null;

    #[ORM\Column(name: 'width_px', type: Types::INTEGER, nullable: true)]
    private ?int $widthPx = null;

    #[ORM\Column(name: 'height_px', type: Types::INTEGER, nullable: true)]
    private ?int $heightPx = null;

    #[ORM\Column(name: 'size_bytes', type: Types::BIGINT, nullable: true)]
    private ?int $sizeBytes = null;

    #[ORM\Column(name: 'is_primary', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $isPrimary = false;

    #[ORM\Column(name: 'for_internal_use', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $forInternalUse = false;

    #[ORM\Column(name: 'sort_order', type: Types::INTEGER, options: ['default' => 0])]
    private int $sortOrder = 0;

    /** @var Collection<int, M_AssetTranslation> */
    #[ORM\OneToMany(
        targetEntity: M_AssetTranslation::class,
        mappedBy: 'asset',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $translations;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'storage_key', type: Types::STRING, length: 500, nullable: true)]
    private ?string $storageKey = null;

    public function __construct()
    {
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

    public function getProduct(): ?M_Product { return $this->product; }
    public function setProduct(?M_Product $p): self { $this->product = $p; return $this; }

    public function getType(): E_AssetType { return $this->type; }
    public function setType(E_AssetType $t): self { $this->type = $t; return $this; }

    public function getSourceType(): E_AssetSourceType { return $this->sourceType; }
    public function setSourceType(E_AssetSourceType $t): self { $this->sourceType = $t; return $this; }

    public function getSourceUrl(): ?string { return $this->sourceUrl; }
    public function setSourceUrl(?string $url): self
    {
        if ($url !== null && $url !== '') {
            if (strlen($url) > 2048) {
                throw new \DomainException('Source URL must be at most 2048 characters.');
            }
            if (filter_var($url, FILTER_VALIDATE_URL) === false) {
                throw new \DomainException('Source URL is not a valid URL.');
            }
            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
            if (!in_array($scheme, ['http', 'https'], true)) {
                throw new \DomainException('Only http:// and https:// URLs are allowed.');
            }
            $this->sourceUrl = $url;
        } else {
            $this->sourceUrl = null;
        }
        return $this;
    }

    public function getFileUuid(): ?string { return $this->fileUuid; }
    public function setFileUuid(?string $v): self { $this->fileUuid = $v ?: null; return $this; }

    public function getMimeType(): ?string { return $this->mimeType; }
    public function setMimeType(?string $v): self { $this->mimeType = $v ?: null; return $this; }

    public function getWidthPx(): ?int { return $this->widthPx; }
    public function setWidthPx(?int $v): self { $this->widthPx = $v && $v > 0 ? $v : null; return $this; }

    public function getHeightPx(): ?int { return $this->heightPx; }
    public function setHeightPx(?int $v): self { $this->heightPx = $v && $v > 0 ? $v : null; return $this; }

    public function getSizeBytes(): ?int { return $this->sizeBytes; }
    public function setSizeBytes(?int $v): self { $this->sizeBytes = $v && $v > 0 ? $v : null; return $this; }

    public function isPrimary(): bool { return $this->isPrimary; }
    public function setIsPrimary(bool $v): self { $this->isPrimary = $v; return $this; }

    public function isForInternalUse(): bool { return $this->forInternalUse; }
    public function setForInternalUse(bool $v): self { $this->forInternalUse = $v; return $this; }

    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $v): self { $this->sortOrder = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    /** @return Collection<int, M_AssetTranslation> */
    public function getTranslations(): Collection { return $this->translations; }

    public function getTranslationFor(string $language): ?M_AssetTranslation
    {
        foreach ($this->translations as $t) {
            if ($t->getLanguage() === $language) {
                return $t;
            }
        }
        return null;
    }

    public function addTranslation(M_AssetTranslation $t): self
    {
        if ($t->getAsset() !== $this) {
            $t->setAsset($this);
        }
        if (!$this->translations->contains($t)) {
            $this->translations->add($t);
        }
        return $this;
    }

    public function removeTranslation(M_AssetTranslation $t): self
    {
        $this->translations->removeElement($t);
        return $this;
    }

    /** Alt text for a language, falling back to English, then to first available, then to a placeholder. */
    public function getAltTextFor(string $language): string
    {
        $t = $this->getTranslationFor($language)
            ?? $this->getTranslationFor('en');

        if ($t === null) {
            $first = $this->translations->first();
            $t = $first !== false ? $first : null;
        }

        return $t?->getAltText() ?? '';
    }
    public function getStorageKey(): ?string { return $this->storageKey; }
    public function setStorageKey(?string $v): self
    {
        $this->storageKey = $v ?: null;
        return $this;
    }

    /** Public URL for the asset. Either an external URL or a signed CDN URL. */
    public function getPublicUrl(): ?string
    {
        if ($this->sourceUrl !== null) {
            return $this->sourceUrl;
        }
        if ($this->storageKey !== null) {
            return '/media/' . $this->storageKey;  // served by your app or CDN
        }
        return null;
    }
}