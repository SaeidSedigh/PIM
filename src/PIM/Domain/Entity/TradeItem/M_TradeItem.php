<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\TradeItem;

use App\PIM\Domain\Entity\TradeItem\M_TradeItemTranslation;
use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Enum\Product\E_ProductStatus;
use App\PIM\Domain\Enum\TradeItem\E_DeliveryTimeUom;
use App\Domain\Workstation\Entity\M_Workstation;
use App\PIM\Domain\Entity\Pricing\M_TradeItemPrice;
use App\PIM\Domain\Entity\Pricing\M_TradeItemVat;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\TradeItem\DoctrineTradeItemRepository::class)]
#[ORM\Table(name: 'trade_items')]
#[ORM\UniqueConstraint(name: 'uniq_trade_item_product_code', columns: ['product_id', 'internal_trade_item_code'])]
#[ORM\UniqueConstraint(name: 'uniq_trade_item_ws_gtin', columns: ['owning_workstation_id', 'trade_item_gtin'])]
#[ORM\Index(name: 'idx_trade_item_ws', columns: ['owning_workstation_id'])]
#[ORM\Index(name: 'idx_trade_item_product', columns: ['product_id'])]
#[ORM\Index(name: 'idx_trade_item_status', columns: ['status_code', 'is_orderable'])]
class M_TradeItem
{
    /** Statuses allowed for trade items in MVP. */
    public const ALLOWED_STATUSES = [
        E_ProductStatus::Draft,
        E_ProductStatus::Published,   // mapped as "ACTIVE"
        E_ProductStatus::Inactive,
    ];

    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'trade_item_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_Product::class, inversedBy: 'tradeItems')]
    #[ORM\JoinColumn(name: 'product_id', referencedColumnName: 'product_id', nullable: false, onDelete: 'CASCADE')]
    private M_Product $product;

    #[ORM\ManyToOne(targetEntity: M_Workstation::class)]
    #[ORM\JoinColumn(name: 'owning_workstation_id', referencedColumnName: 'workstation_id', nullable: false, onDelete: 'CASCADE')]
    private M_Workstation $owningWorkstation;

    // --- Identity ---

    #[ORM\Column(name: 'internal_trade_item_code', type: Types::STRING, length: 100)]
    private string $internalCode = '';

    #[ORM\Column(name: 'external_trade_item_id', type: Types::STRING, length: 100, nullable: true)]
    private ?string $externalId = null;

    #[ORM\Column(name: 'trade_item_gtin', type: Types::STRING, length: 14, nullable: true)]
    private ?string $gtin = null;

    #[ORM\Column(name: 'supplier_trade_item_code', type: Types::STRING, length: 100, nullable: true)]
    private ?string $supplierCode = null;

    /** Reserved for ERP integration. No FK until suppliers table exists. */
    #[ORM\Column(name: 'supplier_id', type: Types::BIGINT, nullable: true)]
    private ?int $supplierId = null;

    // --- Status ---

    #[ORM\Column(name: 'status_code', type: Types::STRING, length: 32, enumType: E_ProductStatus::class)]
    private E_ProductStatus $status = E_ProductStatus::Draft;

    #[ORM\Column(name: 'is_orderable', type: Types::BOOLEAN, options: ['default' => true])]
    private bool $isOrderable = true;

    #[ORM\Column(name: 'make_to_stock', type: Types::BOOLEAN, options: ['default' => true])]
    private bool $makeToStock = true;

    #[ORM\Column(name: 'trade_item_start_date', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $startDate = null;

    // --- Ordering ---

    #[ORM\Column(name: 'minimum_order_quantity', type: Types::DECIMAL, precision: 12, scale: 4, nullable: true)]
    private ?string $minimumOrderQuantity = null;

    #[ORM\Column(name: 'order_multiple', type: Types::DECIMAL, precision: 12, scale: 4, nullable: true)]
    private ?string $orderMultiple = null;

    #[ORM\Column(name: 'order_uom', type: Types::STRING, length: 20, nullable: true)]
    private ?string $orderUom = null;

    #[ORM\Column(name: 'price_to_order_unit_factor', type: Types::DECIMAL, precision: 12, scale: 6, nullable: true)]
    private ?string $priceToOrderUnitFactor = null;

    #[ORM\Column(name: 'quantity_of_use_units', type: Types::DECIMAL, precision: 12, scale: 4, nullable: true)]
    private ?string $quantityOfUseUnits = null;

    #[ORM\Column(name: 'smallest_quantity_of_use_units', type: Types::DECIMAL, precision: 12, scale: 4, nullable: true)]
    private ?string $smallestQuantityOfUseUnits = null;

    #[ORM\Column(name: 'use_unit_uom', type: Types::STRING, length: 20, nullable: true)]
    private ?string $useUnitUom = null;

    #[ORM\Column(name: 'is_cuttable', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $isCuttable = false;

    // --- Physical ---

    #[ORM\Column(name: 'trade_item_weight', type: Types::DECIMAL, precision: 12, scale: 3, nullable: true)]
    private ?string $weight = null;

    #[ORM\Column(name: 'trade_item_weight_uom', type: Types::STRING, length: 10, nullable: true)]
    private ?string $weightUom = null;

    #[ORM\Column(name: 'trade_item_width', type: Types::DECIMAL, precision: 12, scale: 3, nullable: true)]
    private ?string $width = null;

    #[ORM\Column(name: 'trade_item_height', type: Types::DECIMAL, precision: 12, scale: 3, nullable: true)]
    private ?string $height = null;

    #[ORM\Column(name: 'trade_item_depth', type: Types::DECIMAL, precision: 12, scale: 3, nullable: true)]
    private ?string $depth = null;

    #[ORM\Column(name: 'trade_item_dimension_uom', type: Types::STRING, length: 10, nullable: true)]
    private ?string $dimensionUom = null;

    #[ORM\Column(name: 'trade_item_volume', type: Types::DECIMAL, precision: 12, scale: 3, nullable: true)]
    private ?string $volume = null;

    #[ORM\Column(name: 'trade_item_volume_uom', type: Types::STRING, length: 10, nullable: true)]
    private ?string $volumeUom = null;

    // --- Packaging ---

    #[ORM\Column(name: 'trade_item_package_type_code', type: Types::STRING, length: 20, nullable: true)]
    private ?string $packageTypeCode = null;

    #[ORM\Column(name: 'trade_item_packages', type: Types::INTEGER, nullable: true)]
    private ?int $packages = null;

    #[ORM\Column(name: 'packaging_stackable', type: Types::INTEGER, nullable: true)]
    private ?int $packagingStackable = null;

    #[ORM\Column(name: 'trade_item_package_fragile', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $packageFragile = false;

    #[ORM\Column(name: 'trade_item_package_best_before', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $packageBestBefore = false;

    // --- Delivery ---

    #[ORM\Column(name: 'delivery_time_min', type: Types::INTEGER, nullable: true)]
    private ?int $deliveryTimeMin = null;

    #[ORM\Column(name: 'delivery_time_max', type: Types::INTEGER, nullable: true)]
    private ?int $deliveryTimeMax = null;

    #[ORM\Column(name: 'delivery_time_uom', type: Types::STRING, length: 8, enumType: E_DeliveryTimeUom::class, nullable: true)]
    private ?E_DeliveryTimeUom $deliveryTimeUom = null;

    // --- Translations ---

    /** @var Collection<int, M_TradeItemTranslation> */
    #[ORM\OneToMany(
        targetEntity: M_TradeItemTranslation::class,
        mappedBy: 'tradeItem',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $translations;
    
    /// --- TradeItemPrice ---

    /** @var Collection<int, M_TradeItemPrice> */
    #[ORM\OneToMany(
        targetEntity: M_TradeItemPrice::class,
        mappedBy: 'tradeItem',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $prices;

    /** @var Collection<int, M_TradeItemVat> */
    #[ORM\OneToMany(
        targetEntity: M_TradeItemVat::class,
        mappedBy: 'tradeItem',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $vatRates;
    
    
    // --- Timestamps ---

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
        $this->translations = new ArrayCollection();
        $this->prices = new ArrayCollection();
        $this->vatRates = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getProduct(): M_Product { return $this->product; }
    public function setProduct(M_Product $p): self
    {
        if (isset($this->owningWorkstation)
            && $p->getOwningWorkstation()->getId() !== $this->owningWorkstation->getId()) {
            throw new \DomainException('Product belongs to a different workstation.');
        }
        $this->product = $p;
        if (!isset($this->owningWorkstation)) {
            $this->owningWorkstation = $p->getOwningWorkstation();
        }
        return $this;
    }

    public function getOwningWorkstation(): M_Workstation { return $this->owningWorkstation; }
    public function assignOwningWorkstation(M_Workstation $ws): self { $this->owningWorkstation = $ws; return $this; }

    // --- Identity ---

    public function getInternalCode(): string { return $this->internalCode; }
    public function setInternalCode(string $code): self
    {
        $code = trim($code);
        if ($code === '' || strlen($code) > 100) {
            throw new \DomainException('Trade item code must be 1–100 characters.');
        }
        $this->internalCode = $code;
        $this->touch();
        return $this;
    }

    public function getExternalId(): ?string { return $this->externalId; }
    public function setExternalId(?string $v): self { $this->externalId = $v ?: null; $this->touch(); return $this; }

    public function getGtin(): ?string { return $this->gtin; }
    public function setGtin(?string $gtin): self
    {
        if ($gtin !== null && $gtin !== '') {
            if (!preg_match('/^\d{8}$|^\d{12}$|^\d{13}$|^\d{14}$/', $gtin)) {
                throw new \DomainException('GTIN must be 8, 12, 13, or 14 digits.');
            }
            $this->gtin = $gtin;
        } else {
            $this->gtin = null;
        }
        $this->touch();
        return $this;
    }

    public function getSupplierCode(): ?string { return $this->supplierCode; }
    public function setSupplierCode(?string $v): self { $this->supplierCode = $v ?: null; $this->touch(); return $this; }

    public function getSupplierId(): ?int { return $this->supplierId; }
    public function setSupplierId(?int $id): self { $this->supplierId = $id; $this->touch(); return $this; }

    // --- Status ---

    public function getStatus(): E_ProductStatus { return $this->status; }
    public function setStatus(E_ProductStatus $s): self
    {
        if (!in_array($s, self::ALLOWED_STATUSES, true)) {
            throw new \DomainException(sprintf(
                'Status "%s" is not allowed for trade items. Allowed: DRAFT, PUBLISHED (active), INACTIVE.',
                $s->value,
            ));
        }
        $this->status = $s;
        $this->touch();
        return $this;
    }

    public function isOrderable(): bool { return $this->isOrderable; }
    public function setIsOrderable(bool $v): self { $this->isOrderable = $v; $this->touch(); return $this; }

    public function isMakeToStock(): bool { return $this->makeToStock; }
    public function setMakeToStock(bool $v): self { $this->makeToStock = $v; $this->touch(); return $this; }

    /**
     * A trade item is truly orderable only if:
     *   - its own status = PUBLISHED (which is the trade-item's "ACTIVE")
     *   - is_orderable flag is true
     *   - its parent product is PUBLISHED
     */
    public function isCurrentlyOrderable(): bool
    {
        return $this->isOrderable
            && $this->status === E_ProductStatus::Published
            && $this->product->getStatus() === E_ProductStatus::Published;
    }

    public function getStartDate(): ?\DateTimeImmutable { return $this->startDate; }
    public function setStartDate(?\DateTimeImmutable $d): self { $this->startDate = $d; $this->touch(); return $this; }

    // --- Ordering ---

    public function getMinimumOrderQuantity(): ?string { return $this->minimumOrderQuantity; }
    public function setMinimumOrderQuantity(?string $v): self { $this->minimumOrderQuantity = $this->nullDecimal($v); $this->touch(); return $this; }

    public function getOrderMultiple(): ?string { return $this->orderMultiple; }
    public function setOrderMultiple(?string $v): self { $this->orderMultiple = $this->nullDecimal($v); $this->touch(); return $this; }

    public function getOrderUom(): ?string { return $this->orderUom; }
    public function setOrderUom(?string $v): self { $this->orderUom = $v ?: null; $this->touch(); return $this; }

    public function getPriceToOrderUnitFactor(): ?string { return $this->priceToOrderUnitFactor; }
    public function setPriceToOrderUnitFactor(?string $v): self { $this->priceToOrderUnitFactor = $this->nullDecimal($v); $this->touch(); return $this; }

    public function getQuantityOfUseUnits(): ?string { return $this->quantityOfUseUnits; }
    public function setQuantityOfUseUnits(?string $v): self { $this->quantityOfUseUnits = $this->nullDecimal($v); $this->touch(); return $this; }

    public function getSmallestQuantityOfUseUnits(): ?string { return $this->smallestQuantityOfUseUnits; }
    public function setSmallestQuantityOfUseUnits(?string $v): self { $this->smallestQuantityOfUseUnits = $this->nullDecimal($v); $this->touch(); return $this; }

    public function getUseUnitUom(): ?string { return $this->useUnitUom; }
    public function setUseUnitUom(?string $v): self { $this->useUnitUom = $v ?: null; $this->touch(); return $this; }

    public function isCuttable(): bool { return $this->isCuttable; }
    public function setIsCuttable(bool $v): self { $this->isCuttable = $v; $this->touch(); return $this; }

    // --- Physical ---

    public function getWeight(): ?string { return $this->weight; }
    public function setWeight(?string $v, ?string $uom = null): self
    {
        $this->weight = $this->nullDecimal($v);
        if ($uom !== null) { $this->weightUom = $uom ?: null; }
        $this->touch();
        return $this;
    }
    public function getWeightUom(): ?string { return $this->weightUom; }
    public function setWeightUom(?string $v): self { $this->weightUom = $v ?: null; $this->touch(); return $this; }

    public function getWidth(): ?string { return $this->width; }
    public function getHeight(): ?string { return $this->height; }
    public function getDepth(): ?string { return $this->depth; }
    public function setDimensions(?string $w, ?string $h, ?string $d, ?string $uom): self
    {
        $this->width = $this->nullDecimal($w);
        $this->height = $this->nullDecimal($h);
        $this->depth = $this->nullDecimal($d);
        $this->dimensionUom = $uom ?: null;
        $this->touch();
        return $this;
    }
    public function getDimensionUom(): ?string { return $this->dimensionUom; }
    public function setDimensionUom(?string $v): self { $this->dimensionUom = $v ?: null; $this->touch(); return $this; }

    public function getVolume(): ?string { return $this->volume; }
    public function setVolume(?string $v, ?string $uom = null): self
    {
        $this->volume = $this->nullDecimal($v);
        if ($uom !== null) { $this->volumeUom = $uom ?: null; }
        $this->touch();
        return $this;
    }
    public function getVolumeUom(): ?string { return $this->volumeUom; }
    public function setVolumeUom(?string $v): self { $this->volumeUom = $v ?: null; $this->touch(); return $this; }

    // --- Packaging ---

    public function getPackageTypeCode(): ?string { return $this->packageTypeCode; }
    public function setPackageTypeCode(?string $v): self { $this->packageTypeCode = $v ?: null; $this->touch(); return $this; }

    public function getPackages(): ?int { return $this->packages; }
    public function setPackages(?int $v): self { $this->packages = $v && $v > 0 ? $v : null; $this->touch(); return $this; }

    public function getPackagingStackable(): ?int { return $this->packagingStackable; }
    public function setPackagingStackable(?int $v): self { $this->packagingStackable = $v && $v >= 0 ? $v : null; $this->touch(); return $this; }

    public function isPackageFragile(): bool { return $this->packageFragile; }
    public function setPackageFragile(bool $v): self { $this->packageFragile = $v; $this->touch(); return $this; }

    public function isPackageBestBefore(): bool { return $this->packageBestBefore; }
    public function setPackageBestBefore(bool $v): self { $this->packageBestBefore = $v; $this->touch(); return $this; }

    // --- Delivery ---

    public function getDeliveryTimeMin(): ?int { return $this->deliveryTimeMin; }
    public function setDeliveryTimeMin(?int $v): self { $this->deliveryTimeMin = $v; $this->touch(); return $this; }

    public function getDeliveryTimeMax(): ?int { return $this->deliveryTimeMax; }
    public function setDeliveryTimeMax(?int $v): self { $this->deliveryTimeMax = $v; $this->touch(); return $this; }

    public function getDeliveryTimeUom(): ?E_DeliveryTimeUom { return $this->deliveryTimeUom; }
    public function setDeliveryTimeUom(?E_DeliveryTimeUom $u): self { $this->deliveryTimeUom = $u; $this->touch(); return $this; }

    public function setDeliveryTime(?int $min, ?int $max, ?E_DeliveryTimeUom $uom): self
    {
        if ($min !== null && $max !== null && $min > $max) {
            throw new \DomainException('Delivery time min cannot be greater than max.');
        }
        $this->deliveryTimeMin = $min;
        $this->deliveryTimeMax = $max;
        $this->deliveryTimeUom = $uom;
        $this->touch();
        return $this;
    }

    // --- Translations ---

    /** @return Collection<int, M_TradeItemTranslation> */
    public function getTranslations(): Collection { return $this->translations; }

    public function getTranslationFor(string $language): ?M_TradeItemTranslation
    {
        foreach ($this->translations as $t) {
            if ($t->getLanguage() === $language) {
                return $t;
            }
        }
        return null;
    }

    public function getPrimaryTranslation(): ?M_TradeItemTranslation
    {
        return $this->getTranslationFor('en') ?? ($this->translations->first() ?: null);
    }

    public function getDisplayTitle(): string
    {
        return $this->getPrimaryTranslation()?->getTitle() ?? $this->internalCode;
    }

    public function addTranslation(M_TradeItemTranslation $t): self
    {
        if ($t->getTradeItem() !== $this) { $t->setTradeItem($this); }
        if (!$this->translations->contains($t)) { $this->translations->add($t); }
        return $this;
    }

    public function removeTranslation(M_TradeItemTranslation $t): self
    {
        $this->translations->removeElement($t);
        return $this;
    }

    /** @return string[] */
    public function getTranslatedLanguages(): array
    {
        $codes = [];
        foreach ($this->translations as $t) { $codes[] = $t->getLanguage(); }
        return $codes;
    }

    // --- Timestamps ---

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }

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
    
    // ---  Helper methods ---

    /** @return Collection<int, M_TradeItemPrice> */
    public function getPrices(): Collection { return $this->prices; }

    public function addPrice(M_TradeItemPrice $price): self
    {
        if ($price->getTradeItem() !== $this) {
            $price->setTradeItem($this);
        }
        if (!$this->prices->contains($price)) {
            $this->prices->add($price);
        }
        return $this;
    }

    public function removePrice(M_TradeItemPrice $price): self
    {
        $this->prices->removeElement($price);
        return $this;
    }

    public function getPriceFor(M_PriceList $list): ?M_TradeItemPrice
    {
        foreach ($this->prices as $p) {
            if ($p->getPriceList()->getId() === $list->getId()) {
                return $p;
            }
        }
        return null;
    }

    /** @return Collection<int, M_TradeItemVat> */
    public function getVatRates(): Collection { return $this->vatRates; }

    public function addVatRate(M_TradeItemVat $vat): self
    {
        if ($vat->getTradeItem() !== $this) {
            $vat->setTradeItem($this);
        }
        if (!$this->vatRates->contains($vat)) {
            $this->vatRates->add($vat);
        }
        return $this;
    }

    public function removeVatRate(M_TradeItemVat $vat): self
    {
        $this->vatRates->removeElement($vat);
        return $this;
    }

    public function getVatRateFor(string $countryCode): ?M_TradeItemVat
    {
        $countryCode = strtoupper($countryCode);
        foreach ($this->vatRates as $v) {
            if ($v->getCountryCode() === $countryCode) {
                return $v;
            }
        }
        return null;
    }
}