<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Product;

use App\PIM\Domain\Entity\Brand\M_Brand;
use App\PIM\Domain\Entity\Category\M_Category;
use App\PIM\Domain\Entity\Manufacturer\M_Manufacturer;
use App\PIM\Domain\Entity\CustomClass\M_CustomClassAttachment;
use App\PIM\Domain\Entity\Channel\M_ProductChannelState;
use App\PIM\Domain\Enum\Product\E_ProductKind;
use App\PIM\Domain\Enum\Product\E_ProductStatus;
use App\PIM\Domain\Enum\Product\E_ProductType;
use App\PIM\Domain\Entity\TradeItem\M_TradeItem;

use App\PIM\Domain\Entity\Etim\M_EtimClass;

use App\DAM\Domain\Entity\Asset\M_Asset;

use App\Domain\User\Entity\M_User;
use App\Domain\Workstation\Entity\M_Workstation;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\DoctrineProductRepository::class)]
#[ORM\Table(name: 'products')]
#[ORM\UniqueConstraint(name: 'uniq_product_ws_code', columns: ['owning_workstation_id', 'internal_product_code'])]
#[ORM\Index(name: 'idx_product_ws_status', columns: ['owning_workstation_id', 'status_code'])]
#[ORM\Index(name: 'idx_product_ws_manufacturer', columns: ['owning_workstation_id', 'manufacturer_id'])]
#[ORM\Index(name: 'idx_product_gtin', columns: ['product_gtin'])]
class M_Product
{
    /** Surrogate PK. Assigned at flush; null until persist() completes. */
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'product_id', type: Types::BIGINT)]
    private ?int $id = null;
    /**
     * Tenant scope. Every Product belongs to exactly one Workstation; all
     * cross-references (manufacturer, brand, category, trade items) MUST
     * resolve to the same workstation. Immutable after creation — workstation
     * transfer is an admin operation, not a setter.
     */
    #[ORM\ManyToOne(targetEntity: M_Workstation::class)]
    #[ORM\JoinColumn(name: 'owning_workstation_id', referencedColumnName: 'workstation_id', nullable: false, onDelete: 'CASCADE')]
    private M_Workstation $owningWorkstation;
    
    /** Audit: which user created the record. Set once, never mutated. */
    #[ORM\ManyToOne(targetEntity: M_User::class)]
    #[ORM\JoinColumn(name: 'created_by_user_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?M_User $createdByUser = null;

    // --- Identity ---

    /**
     * Primary human-facing SKU. Unique per workstation only — two workstations
     * may legitimately own the same code. Validated for non-empty + length here;
     * uniqueness enforced by uniq_product_ws_code.
     */
    #[ORM\Column(name: 'internal_product_code', type: Types::STRING, length: 100)]
    private string $internalProductCode = '';
    /**
     * Identifier from an upstream system (ERP, supplier feed). Globally unique
     * — used for import reconciliation, NOT for user-facing display.
     */
    #[ORM\Column(name: 'external_product_id', type: Types::STRING, length: 100, nullable: true)]
    private ?string $externalProductId = null;
    
    /** The manufacturer's own part number. Informational; not used for lookups. */
    #[ORM\Column(name: 'manufacturer_product_code', type: Types::STRING, length: 100, nullable: true)]
    private ?string $manufacturerProductCode = null;
    
    /**
     * GS1 barcode. Allowed lengths: 8 (EAN-8), 12 (UPC-A), 13 (EAN-13),
     * 14 (GTIN-14, carton level). Nullable because virtual/service products
     * have no physical barcode.
     */
    #[ORM\Column(name: 'product_gtin', type: Types::STRING, length: 14, nullable: true)]
    private ?string $productGtin = null;
    
    /**
     * "Is it a real stockable thing?"
     *   REGULAR — a tangible item tracked in inventory.
     *   VIRTUAL — a bundle, placeholder, or computed product with no stock.
     * Orthogonal to productKind. Drives inventory & shipping rules.
     */
    #[ORM\Column(name: 'product_type', type: Types::STRING, length: 16, enumType: E_ProductType::class)]
    private E_ProductType $productType = E_ProductType::Regular;
    
    /**
     * "How is it sold?"
     *   PHYSICAL — ships as goods.
     *   SERVICE  — performed, no shipment.
     *   LICENCE  — grants rights, no physical delivery.
     *   CONTRACT — agreement, no shipment.
     * Drives tax, fulfilment, and channel eligibility.
     */
    #[ORM\Column(name: 'product_kind', type: Types::STRING, length: 16, enumType: E_ProductKind::class)]
    private E_ProductKind $productKind = E_ProductKind::Physical;

    // --- References (nullable for backward compat with Epic 5 seeds) ---
    /**
     * The actual maker of the product. Nullable only for backward compat with
     * legacy seeds — new products must set this. Must belong to the same
     * workstation as the product.
     */
    #[ORM\ManyToOne(targetEntity: M_Manufacturer::class)]
    #[ORM\JoinColumn(name: 'manufacturer_id', referencedColumnName: 'manufacturer_id', nullable: true, onDelete: 'RESTRICT')]
    private ?M_Manufacturer $manufacturer = null;
    
    /**
     * Denormalized snapshot of manufacturer's display name. Copied at write time
     * so historic records stay accurate even if the manufacturer renames.
     * NEVER re-derive from `$this->manufacturer` on read — refresh it explicitly
     * via setManufacturer().
     */
    #[ORM\Column(name: 'manufacturer_name', type: Types::STRING, length: 255, nullable: true)]
    private ?string $manufacturerName = null;
    
    /**
     * Commercial brand. A brand always belongs to a manufacturer; the product's
     * brand MUST belong to the product's manufacturer. Setting a manufacturer
     * that differs from the brand's owner will null the brand — enforce it in
     * setManufacturer(), not in setBrand().
     */
    #[ORM\ManyToOne(targetEntity: M_Brand::class)]
    #[ORM\JoinColumn(name: 'brand_id', referencedColumnName: 'brand_id', nullable: true, onDelete: 'RESTRICT')]
    private ?M_Brand $brand = null;
    
    /** Denormalized snapshot of brand's display name. Same rules as manufacturerName. */
    /** Denormalized snapshot — copied at create/edit, never cascaded on rename */
    #[ORM\Column(name: 'brand_name', type: Types::STRING, length: 255, nullable: true)]
    private ?string $brandName = null;

    // --- Physical ---
    /**
     * Net weight. Stored as a string to preserve the exact DECIMAL(12,3) value
     * from the DB — casting to float loses precision on large SKUs. Pair with
     * productWeightUom; a weight without a UOM is meaningless.
     */
    #[ORM\Column(name: 'product_weight', type: Types::DECIMAL, precision: 12, scale: 3, nullable: true)]
    private ?string $productWeight = null;
    
    /** Weight unit (e.g. KGM, GRM, LBR). ISO code, free-form string. */
    #[ORM\Column(name: 'product_weight_uom', type: Types::STRING, length: 10, nullable: true)]
    private ?string $productWeightUom = null;
    
    /** Width. Same DECIMAL-as-string rationale as productWeight. */
    #[ORM\Column(name: 'product_width', type: Types::DECIMAL, precision: 12, scale: 3, nullable: true)]
    private ?string $productWidth = null;

    /** Height. */
    #[ORM\Column(name: 'product_height', type: Types::DECIMAL, precision: 12, scale: 3, nullable: true)]
    private ?string $productHeight = null;

    /** Depth. */
    #[ORM\Column(name: 'product_depth', type: Types::DECIMAL, precision: 12, scale: 3, nullable: true)]
    private ?string $productDepth = null;
    
    /**
     * Shared unit for width/height/depth (e.g. MMT, CMT, MTR). All three
     * dimensions are always expressed in the same UOM — do not split.
     */
    #[ORM\Column(name: 'product_dimension_uom', type: Types::STRING, length: 10, nullable: true)]
    private ?string $productDimensionUom = null;

    /** Volume. Distinct UOM from weight and dimensions. */
    #[ORM\Column(name: 'product_volume', type: Types::DECIMAL, precision: 12, scale: 3, nullable: true)]
    private ?string $productVolume = null;
    /** Volume unit (e.g. LTR, MTQ). */
    #[ORM\Column(name: 'product_volume_uom', type: Types::STRING, length: 10, nullable: true)]
    private ?string $productVolumeUom = null;

    // --- Lifecycle ---
    /** Commercial start date — when the product becomes available for sale. */
    #[ORM\Column(name: 'product_start_date', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $productStartDate = null;

    /**
     * Scheduled go-live. Set in the future; a scheduled job flips status_code
     * to PUBLISHED and clears this field. Must be > scheduledUnpublishAt if
     * both are set.
     */
    #[ORM\Column(name: 'scheduled_publish_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $scheduledPublishAt = null;

    /** Scheduled end-of-life. Must be > scheduledPublishAt if both are set. */
    #[ORM\Column(name: 'scheduled_unpublish_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $scheduledUnpublishAt = null;
    
    /**
     * Marks a reusable product template. Template products are excluded from
     * catalogue listings and channel sync; they exist to clone into real SKUs.
     */
    #[ORM\Column(name: 'is_template', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $isTemplate = false;

    // --- Compliance flags ---
    /** RoHS (EU hazardous-substances directive) compliant. */
    #[ORM\Column(name: 'product_rohs', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $productRohs = false;
    
    /** CE mark applied — mandatory for regulated goods sold in the EU. */
    #[ORM\Column(name: 'product_ce_mark', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $productCeMark = false;
    
    /** Safety Data Sheet exists and is current. Required for hazardous goods. */
    #[ORM\Column(name: 'product_sds', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $productSds = false;

    /** Contains batteries — triggers special shipping & disposal rules. */
    #[ORM\Column(name: 'product_contains_batteries', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $productContainsBatteries = false;

    /** REACH (EU chemical regulation) compliant. */
    #[ORM\Column(name: 'product_reach', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $productReach = false;

    // --- Workflow (from Epic 5) ---
    /**
     * Current workflow state. Transition ONLY via submit() / approve() /
     * publish() / archive() — never via a setStatus() escape hatch, which
     * would skip the timestamps that document the transition.
     */
    #[ORM\Column(name: 'status_code', type: Types::STRING, length: 32, enumType: E_ProductStatus::class)]
    private E_ProductStatus $status = E_ProductStatus::Draft;

    /** Set by submit(); marks when the product entered IN_REVIEW. */
    #[ORM\Column(name: 'submitted_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $submittedAt = null;

    /** Set by approve(); marks when the product entered APPROVED. */
    #[ORM\Column(name: 'approved_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $approvedAt = null;
    
    /** Who approved. Cleared together with approvedAt on rejection. */
    #[ORM\ManyToOne(targetEntity: M_User::class)]
    #[ORM\JoinColumn(name: 'approved_by_user_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?M_User $approvedByUser = null;

    // --- Metadata ---
    /**
     * Optimistic-lock counter. Doctrine's #[ORM\Version] increments this on
     * every UPDATE; concurrent writes throw OptimisticLockException instead of
     * silently overwriting. Do NOT increment manually.
     */
    #[ORM\Column(name: 'version', type: Types::INTEGER, options: ['default' => 1])]
    private int $version = 1;
    
    /** Creation time. Set once by the constructor; never mutated. */
    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;
    
    /**
     * Last modification time. Bumped automatically by #[PreUpdate] — do not
     * assign from setters, and do not compare it in business logic
     * (use productStartDate / status timestamps for that).
     */
    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;
    
    /**
     * Soft-delete timestamp. Non-null means "trashed" — excluded from default
     * queries, still recoverable via restore(). Hard-delete is not supported.
     */
    #[ORM\Column(name: 'product_trashed_on', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $trashedOn = null;

    // --- Category links (Epic 2) ---
    /**
     * Category assignments (many-to-many via M_ProductCategory). Mutation ONLY
     * through addCategory() / removeCategory() / setPrimaryCategory() — those
     * enforce workstation scope and exactly-one-primary rules. The getter
     * returns iterable, not Collection, to prevent external ->add() calls.
     */
    /** @var Collection<int, M_ProductCategory> */
    // #[ORM\OneToMany(targetEntity: M_ProductCategory::class,
    //  mappedBy: 'product',
    //  cascade: ['persist', 'remove'],
    //  orphanRemoval: true)]
     #[ORM\OneToMany(
        mappedBy: 'product',
        targetEntity: M_ProductCategory::class,
        orphanRemoval: true,
    )]
    #[ORM\OrderBy(['sortOrder' => 'ASC'])]
    private Collection $categoryLinks;

        /** @var Collection<int, M_ProductTranslation> */
    #[ORM\OneToMany(targetEntity: M_ProductTranslation::class, mappedBy: 'product', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $translations;

    /** @var Collection<int, M_ProductSeo> */
    #[ORM\OneToMany(targetEntity: M_ProductSeo::class, mappedBy: 'product', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $seos;

    /** @var Collection<int, M_Asset> */
    #[ORM\OneToMany(
        targetEntity: M_Asset::class,
        mappedBy: 'product',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $assets;
    
    /** @var Collection<int, M_CustomClassAttachment> */
    #[ORM\OneToMany(
        targetEntity: M_CustomClassAttachment::class,
        mappedBy: 'product',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $customClassAttachments;

    /** @var Collection<int, M_TradeItem> */
    #[ORM\OneToMany(
        targetEntity: M_TradeItem::class,
        mappedBy: 'product',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $tradeItems;

    /** @var Collection<int, M_ProductChannelState> */
    #[ORM\OneToMany(
        targetEntity: M_ProductChannelState::class,
        mappedBy: 'product',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $channelStates;
    
    /** @var Collection<int, M_EtimClass> */
    #[ORM\OneToMany(
        targetEntity: M_EtimClass::class,
        mappedBy: 'product',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $etimClasses;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
        $this->categoryLinks = new ArrayCollection();
        $this->translations = new ArrayCollection();
        $this->seos = new ArrayCollection();
        $this->assets = new ArrayCollection();
        $this->customClassAttachments = new ArrayCollection();
        $this->tradeItems = new ArrayCollection();
        $this->channelStates = new ArrayCollection();
        $this->etimClasses = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getOwningWorkstation(): M_Workstation { return $this->owningWorkstation; }
    public function assignOwningWorkstation(M_Workstation $ws): self { $this->owningWorkstation = $ws; return $this; }

    public function getCreatedByUser(): ?M_User { return $this->createdByUser; }
    public function setCreatedByUser(?M_User $u): self { $this->createdByUser = $u; return $this; }

    // --- Identity ---

    public function getInternalProductCode(): string { return $this->internalProductCode; }
    public function setInternalProductCode(string $code): self
    {
        $code = trim($code);
        if ($code === '' || strlen($code) > 100) {
            throw new \DomainException('Product code must be 1–100 characters.');
        }
        $this->internalProductCode = $code;
        return $this;
    }

    public function getExternalProductId(): ?string { return $this->externalProductId; }
    public function setExternalProductId(?string $v): self { $this->externalProductId = $v ?: null; return $this; }

    public function getManufacturerProductCode(): ?string { return $this->manufacturerProductCode; }
    public function setManufacturerProductCode(?string $v): self { $this->manufacturerProductCode = $v ?: null; return $this; }

    public function getProductGtin(): ?string { return $this->productGtin; }
    public function setProductGtin(?string $gtin): self
    {
        if ($gtin !== null && $gtin !== '') {
            if (!preg_match('/^\d{8}$|^\d{12}$|^\d{13}$|^\d{14}$/', $gtin)) {
                throw new \DomainException('GTIN must be 8, 12, 13, or 14 digits.');
            }
            $this->productGtin = $gtin;
        } else {
            $this->productGtin = null;
        }
        return $this;
    }

    public function getProductType(): E_ProductType { return $this->productType; }
    public function setProductType(E_ProductType $t): self { $this->productType = $t; return $this; }

    public function getProductKind(): E_ProductKind { return $this->productKind; }
    public function setProductKind(E_ProductKind $k): self { $this->productKind = $k; return $this; }

    // --- References with snapshot logic ---

    public function getManufacturer(): ?M_Manufacturer { return $this->manufacturer; }
    public function getManufacturerName(): ?string { return $this->manufacturerName; }

    public function setManufacturer(?M_Manufacturer $m): self
    {
        if ($m !== null && $m->getOwningWorkstation()->getId() !== $this->owningWorkstation->getId()) {
            throw new \DomainException('Manufacturer belongs to a different workstation.');
        }
        $previousId = $this->manufacturer?->getId();
        $this->manufacturer = $m;
        $this->manufacturerName = $m?->getName();

        // Brand is only valid under the manufacturer it was created for.
        if ($m === null || $this->brand?->getManufacturer()->getId() !== $m->getId()) {
            $this->brand = null;
            $this->brandName = null;
        }
        return $this;
    }

    public function getBrand(): ?M_Brand { return $this->brand; }
    public function getBrandName(): ?string { return $this->brandName; }

    public function setBrand(?M_Brand $b): self
    {
        if ($b !== null) {
            if ($this->manufacturer === null) {
                throw new \DomainException('Assign a manufacturer before assigning a brand.');
            }
            if ($b->getManufacturer()->getId() !== $this->manufacturer->getId()) {
                throw new \DomainException('Brand does not belong to the selected manufacturer.');
            }
            if ($b->getOwningWorkstation()->getId() !== $this->owningWorkstation->getId()) {
                throw new \DomainException('Brand belongs to a different workstation.');
            }
        }
        $this->brand = $b;
        $this->brandName = $b?->getName();
        return $this;
    }

    // --- Physical ---

    public function getProductWeight(): ?string { return $this->productWeight; }
    public function setProductWeight(?string $v, ?string $uom = null): self
    {
        $this->productWeight = $this->nullDecimal($v);
        if ($uom !== null) { $this->productWeightUom = $uom ?: null; }
        return $this;
    }

    public function getProductWeightUom(): ?string { return $this->productWeightUom; }
    public function setProductWeightUom(?string $v): self { $this->productWeightUom = $v ?: null; return $this; }

    public function getProductWidth(): ?string { return $this->productWidth; }
    public function getProductHeight(): ?string { return $this->productHeight; }
    public function getProductDepth(): ?string { return $this->productDepth; }
    public function setDimensions(?string $w, ?string $h, ?string $d, ?string $uom): self
    {
        $this->productWidth = $this->nullDecimal($w);
        $this->productHeight = $this->nullDecimal($h);
        $this->productDepth = $this->nullDecimal($d);
        $this->productDimensionUom = $uom ?: null;
        return $this;
    }

    public function getProductDimensionUom(): ?string { return $this->productDimensionUom; }
    public function setProductDimensionUom(?string $v): self { $this->productDimensionUom = $v ?: null; return $this; }

    public function getProductVolume(): ?string { return $this->productVolume; }
    public function setProductVolume(?string $v, ?string $uom = null): self
    {
        $this->productVolume = $this->nullDecimal($v);
        if ($uom !== null) { $this->productVolumeUom = $uom ?: null; }
        return $this;
    }

    public function getProductVolumeUom(): ?string { return $this->productVolumeUom; }
    public function setProductVolumeUom(?string $v): self { $this->productVolumeUom = $v ?: null; return $this; }

    // --- Lifecycle ---

    public function getProductStartDate(): ?\DateTimeImmutable { return $this->productStartDate; }
    public function setProductStartDate(?\DateTimeImmutable $d): self { $this->productStartDate = $d; return $this; }

    public function getScheduledPublishAt(): ?\DateTimeImmutable { return $this->scheduledPublishAt; }
    public function setScheduledPublishAt(?\DateTimeImmutable $v): self { $this->scheduledPublishAt = $v; return $this; }

    public function getScheduledUnpublishAt(): ?\DateTimeImmutable { return $this->scheduledUnpublishAt; }
    public function setScheduledUnpublishAt(?\DateTimeImmutable $v): self { $this->scheduledUnpublishAt = $v; return $this; }

    public function isTemplate(): bool { return $this->isTemplate; }
    public function setIsTemplate(bool $v): self { $this->isTemplate = $v; return $this; }

    // --- Compliance ---

    public function isProductRohs(): bool { return $this->productRohs; }
    public function setProductRohs(bool $v): self { $this->productRohs = $v; return $this; }
    public function isProductCeMark(): bool { return $this->productCeMark; }
    public function setProductCeMark(bool $v): self { $this->productCeMark = $v; return $this; }
    public function isProductSds(): bool { return $this->productSds; }
    public function setProductSds(bool $v): self { $this->productSds = $v; return $this; }
    public function isProductContainsBatteries(): bool { return $this->productContainsBatteries; }
    public function setProductContainsBatteries(bool $v): self { $this->productContainsBatteries = $v; return $this; }
    public function isProductReach(): bool { return $this->productReach; }
    public function setProductReach(bool $v): self { $this->productReach = $v; return $this; }

    // --- Workflow (unchanged from Epic 5) ---

    public function getStatus(): E_ProductStatus { return $this->status; }
    public function setStatus(E_ProductStatus $s): self { $this->status = $s; $this->touch(); return $this; }

    public function getSubmittedAt(): ?\DateTimeImmutable { return $this->submittedAt; }
    public function markSubmitted(): self { $this->submittedAt = new \DateTimeImmutable(); return $this; }

    public function getApprovedAt(): ?\DateTimeImmutable { return $this->approvedAt; }
    public function markApproved(M_User $by): self
    {
        $this->approvedAt = new \DateTimeImmutable();
        $this->approvedByUser = $by;
        return $this;
    }
    public function clearApproval(): self { $this->approvedAt = null; $this->approvedByUser = null; return $this; }
    public function getApprovedByUser(): ?M_User { return $this->approvedByUser; }

    // --- Metadata ---

    public function getVersion(): int { return $this->version; }
    public function bumpVersion(): self { $this->version++; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }

    public function isTrashed(): bool { return $this->trashedOn !== null; }
    public function trash(): self { $this->trashedOn = new \DateTimeImmutable(); return $this; }
    public function restore(): self { $this->trashedOn = null; return $this; }

    // --- Category links ---

    /** @return Collection<int, M_ProductCategory> */
    public function getCategoryLinks(): Collection { return $this->categoryLinks; }

    public function hasCategory(M_Category $category): bool
    {
        foreach ($this->categoryLinks as $link) {
            if ($link->getCategory()->getId() === $category->getId()) {
                return true;
            }
        }
        return false;
    }

    public function addCategory(M_Category $category, int $sortOrder = 0): M_ProductCategory
    {
        if ($category->getOwningWorkstation()->getId() !== $this->owningWorkstation->getId()) {
            throw new \DomainException('Category belongs to a different workstation.');
        }
        if ($this->hasCategory($category)) {
            throw new \DomainException('Category already assigned to this product.');
        }

        $link = new M_ProductCategory();
        $link->setProduct($this);
        $link->setCategory($category);
        $link->setSortOrder($sortOrder);

        // first category becomes primary automatically
        if ($this->categoryLinks->isEmpty()) {
            $link->setIsPrimary(true);
        }

        $this->categoryLinks->add($link);
        return $link;
    }

    public function removeCategory(M_Category $category): void
    {
        foreach ($this->categoryLinks as $link) {
            if ($link->getCategory()->getId() === $category->getId()) {
                $wasPrimary = $link->isPrimary();
                $this->categoryLinks->removeElement($link);

                // promote another category if we removed the primary
                if ($wasPrimary) {
                    $remaining = $this->categoryLinks->first();
                    if ($remaining !== false) {
                        $remaining->setIsPrimary(true);
                    }
                }
                return;
            }
        }
    }

    public function getPrimaryCategory(): ?M_Category
    {
        foreach ($this->categoryLinks as $link) {
            if ($link->isPrimary()) {
                return $link->getCategory();
            }
        }
        return null;
    }

    public function setPrimaryCategory(M_Category $category): void
    {
        $found = false;
        foreach ($this->categoryLinks as $link) {
            $isThis = $link->getCategory()->getId() === $category->getId();
            $link->setIsPrimary($isThis);
            if ($isThis) { $found = true; }
        }
        if (!$found) {
            throw new \DomainException('Category not assigned to this product.');
        }
    }
    
    // ---- PRODUCT TRANSLATION
    /** @return Collection<int, M_ProductTranslation> */
    public function getTranslations(): Collection { return $this->translations; }

    public function getTranslationFor(string $language): ?M_ProductTranslation
    {
        foreach ($this->translations as $t) {
            if ($t->getLanguage() === $language) {
                return $t;
            }
        }
        return null;
    }

    public function addTranslation(M_ProductTranslation $t): self
    {
        if ($t->getProduct() !== $this) {
            $t->setProduct($this);
        }
        if (!$this->translations->contains($t)) {
            $this->translations->add($t);
        }
        return $this;
    }

    public function removeTranslation(M_ProductTranslation $t): self
    {
        $this->translations->removeElement($t);
        return $this;
    }

    /** @return Collection<int, M_ProductSeo> */
    public function getSeos(): Collection { return $this->seos; }

    public function getSeoFor(string $language): ?M_ProductSeo
    {
        foreach ($this->seos as $s) {
            if ($s->getLanguage() === $language) {
                return $s;
            }
        }
        return null;
    }

    public function addSeo(M_ProductSeo $s): self
    {
        if ($s->getProduct() !== $this) {
            $s->setProduct($this);
        }
        if (!$this->seos->contains($s)) {
            $this->seos->add($s);
        }
        return $this;
    }

    public function removeSeo(M_ProductSeo $s): self
    {
        $this->seos->removeElement($s);
        return $this;
    }

    /** Primary = English translation if present, else the first available language. */
    public function getPrimaryTranslation(): ?M_ProductTranslation
    {
        return $this->getTranslationFor('en') ?? ($this->translations->first() ?: null);
    }

    /** Display title — falls back to internal code when no translations exist yet. */
    public function getDisplayTitle(): string
    {
        return $this->getPrimaryTranslation()?->getTitle() ?? $this->internalProductCode;
    }

    /** @return string[] language codes currently translated */
    public function getTranslatedLanguages(): array
    {
        $codes = [];
        foreach ($this->translations as $t) {
            $codes[] = $t->getLanguage();
        }
        return $codes;
    }

    // -==== ASSETS ====-
    // -==== ASSETS ====-
    // -==== ASSETS ====-
    
    /** @return Collection<int, M_Asset> */
    public function getAssets(): Collection { return $this->assets; }

    public function addAsset(M_Asset $a): self
    {
        if ($a->getProduct() !== $this) {
            $a->setProduct($this);
        }
        if (!$this->assets->contains($a)) {
            $this->assets->add($a);
        }
        return $this;
    }

    public function removeAsset(M_Asset $a): self
    {
        $this->assets->removeElement($a);
        return $this;
    }

    /**
     * Primary image is the first IMAGE-type asset marked is_primary.
     * Returns null if no image exists.
     */
    public function getPrimaryImage(): ?M_Asset
    {
        foreach ($this->assets as $a) {
            if ($a->getType() === \App\DAM\Domain\Enum\Asset\E_AssetType::Image && $a->isPrimary()) {
                return $a;
            }
        }
        return null;
    }

    /** @return M_Asset[] — all IMAGE-type assets, ordered by sortOrder then id */
    public function getImageAssets(): array
    {
        $images = [];
        foreach ($this->assets as $a) {
            if ($a->getType() === \App\DAM\Domain\Enum\Asset\E_AssetType::Image) {
                $images[] = $a;
            }
        }
        usort($images, fn (M_Asset $a, M_Asset $b) =>
            [$a->getSortOrder(), $a->getId()] <=> [$b->getSortOrder(), $b->getId()]
        );
        return $images;
    }

    public function hasAnyImage(): bool
    {
        foreach ($this->assets as $a) {
            if ($a->getType() === \App\DAM\Domain\Enum\Asset\E_AssetType::Image) {
                return true;
            }
        }
        return false;
    }

    /** @return Collection<int, M_CustomClassAttachment> */
    public function getCustomClassAttachments(): Collection { return $this->customClassAttachments; }

    public function addCustomClassAttachment(M_CustomClassAttachment $a): self
    {
        if ($a->getProduct() !== $this) {
            $a->setProduct($this);
        }
        if (!$this->customClassAttachments->contains($a)) {
            $this->customClassAttachments->add($a);
        }
        return $this;
    }

    public function removeCustomClassAttachment(M_CustomClassAttachment $a): self
    {
        $this->customClassAttachments->removeElement($a);
        return $this;
    }

    public function getCustomClassAttachmentFor(\App\PIM\Domain\CustomClass\Entity\M_CustomClassDefinition $class): ?M_CustomClassAttachment
    {
        foreach ($this->customClassAttachments as $a) {
            if ($a->getCustomClass()->getId() === $class->getId()) {
                return $a;
            }
        }
        return null;
    }

    /** @return M_CustomClassAttachment[] attachments that have at least one missing required feature */
    public function getAttachmentsWithMissingRequiredFeatures(): array
    {
        $bad = [];
        foreach ($this->customClassAttachments as $a) {
            if (!$a->hasAllRequiredFeaturesFilled()) {
                $bad[] = $a;
            }
        }
        return $bad;
    }
    
    // -==== TRADE-ITEMS ====-
    // -==== TRADE-ITEMS ====-
    // -==== TRADE-ITEMS ====-
    
    /** @return Collection<int, M_TradeItem> */
    public function getTradeItems(): Collection { return $this->tradeItems; }

    public function addTradeItem(M_TradeItem $t): self
    {
        if ($t->getProduct() !== $this) {
            $t->setProduct($this);
        }
        if (!$this->tradeItems->contains($t)) {
            $this->tradeItems->add($t);
        }
        return $this;
    }

    public function removeTradeItem(M_TradeItem $t): self
    {
        $this->tradeItems->removeElement($t);
        return $this;
    }

    /** @return M_TradeItem[] trade items that are currently orderable */
    public function getOrderableTradeItems(): array
    {
        $list = [];
        foreach ($this->tradeItems as $t) {
            if ($t->isCurrentlyOrderable()) {
                $list[] = $t;
            }
        }
        return $list;
    }
    
    // -==== CHANNEL ====-
    // -==== CHANNEL ====-
    // -==== CHANNEL ====-
    
    /** @return Collection<int, M_ProductChannelState> */
    public function getChannelStates(): Collection { return $this->channelStates; }

    public function getChannelStateFor(\App\PIM\Domain\Channel\Entity\M_Channel $channel): ?M_ProductChannelState
    {
        foreach ($this->channelStates as $s) {
            if ($s->getChannel()->getId() === $channel->getId()) {
                return $s;
            }
        }
        return null;
    }

    public function isLiveOnChannel(\App\PIM\Domain\Channel\Entity\M_Channel $channel): bool
    {
        $state = $this->getChannelStateFor($channel);
        return $state !== null && $state->getSyncStatus()->isHealthy();
    }

    public function addChannelState(M_ProductChannelState $s): self
    {
        if ($s->getProduct() !== $this) { $s->setProduct($this); }
        if (!$this->channelStates->contains($s)) { $this->channelStates->add($s); }
        return $this;
    }

    public function removeChannelState(M_ProductChannelState $s): self
    {
        $this->channelStates->removeElement($s);
        return $this;
    }
    
    // -==== ETIM ====-
    // -==== ETIM ====-
    // -==== ETIM ====-
    
    /** @return Collection<int, M_EtimClass> */
    public function getEtimClasses(): Collection { return $this->etimClasses; }

    public function addEtimClass(M_EtimClass $e): self
    {
        if ($e->getProduct() !== $this) { $e->setProduct($this); }
        if (!$this->etimClasses->contains($e)) { $this->etimClasses->add($e); }
        return $this;
    }

    public function removeEtimClass(M_EtimClass $e): self
    {
        $this->etimClasses->removeElement($e);
        return $this;
    }

    public function getEtimClassByCode(string $code): ?M_EtimClass
    {
        $code = strtoupper($code);
        foreach ($this->etimClasses as $e) {
            if ($e->getClassCode() === $code) { return $e; }
        }
        return null;
    }
    // --- Internal helpers ---

    private function touch(): void { $this->updatedAt = new \DateTimeImmutable(); }

    private function nullDecimal(?string $v): ?string
    {
        if ($v === null || $v === '') { return null; }
        $v = str_replace(',', '.', $v);
        if (!is_numeric($v)) {
            throw new \DomainException(sprintf('Numeric value expected, got "%s".', $v));
        }
        return $v;
    }

    
}