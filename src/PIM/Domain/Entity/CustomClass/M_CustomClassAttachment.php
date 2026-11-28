<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\CustomClass;

use App\PIM\Domain\Enum\CustomClass\E_CustomClassOwnerType;
use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Entity\TradeItem\M_TradeItem;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\CustomClass\DoctrineCustomClassAttachmentRepository::class)]
#[ORM\Table(name: 'custom_class_attachments')]
#[ORM\UniqueConstraint(name: 'uniq_custom_attach_product_class', columns: ['product_id', 'class_id'])]
#[ORM\UniqueConstraint(name: 'uniq_custom_attach_trade_item_class', columns: ['trade_item_id', 'class_id'])]
#[ORM\Index(name: 'idx_custom_attach_class', columns: ['class_id'])]
#[ORM\Index(name: 'idx_custom_attach_trade_item', columns: ['trade_item_id'])]
class M_CustomClassAttachment
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'attachment_id', type: Types::BIGINT)]
    private ?int $id = null;

    /**
     * Owner discriminator. For now only PRODUCT is allowed.
     * When trade_items ships, add `trade_item_id` nullable FK and a CHECK
     * constraint enforcing exactly one of `product_id` / `trade_item_id`.
     */
    #[ORM\Column(name: 'owner_type', type: Types::STRING, length: 16, enumType: E_CustomClassOwnerType::class, options: ['default' => 'PRODUCT'])]
    private E_CustomClassOwnerType $ownerType = E_CustomClassOwnerType::Product;

    #[ORM\ManyToOne(targetEntity: M_Product::class, inversedBy: 'customClassAttachments')]
    #[ORM\JoinColumn(name: 'product_id', referencedColumnName: 'product_id', nullable: true, onDelete: 'CASCADE')]
    private ?M_Product $product = null;
    
    #[ORM\ManyToOne(targetEntity: M_TradeItem::class)]
    #[ORM\JoinColumn(name: 'trade_item_id', referencedColumnName: 'trade_item_id', nullable: true, onDelete: 'CASCADE')]
    private ?M_TradeItem $tradeItem = null;

    #[ORM\ManyToOne(targetEntity: M_CustomClassDefinition::class)]
    #[ORM\JoinColumn(name: 'class_id', referencedColumnName: 'class_id', nullable: false, onDelete: 'RESTRICT')]
    private M_CustomClassDefinition $customClass;

    /** @var Collection<int, M_CustomFeatureValue> */
    #[ORM\OneToMany(
        targetEntity: M_CustomFeatureValue::class,
        mappedBy: 'attachment',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $values;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->values = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getOwnerType(): E_CustomClassOwnerType { return $this->ownerType; }

    public function getProduct(): ?M_Product { return $this->product; }
    public function setProduct(?M_Product $product): self
    {
        if ($product !== null && $this->tradeItem !== null) {
            throw new \DomainException('Attachment cannot be attached to both a product and a trade item.');
        }
        if ($product === null) {
            $this->product = null;
            return $this;
        }
        if ($product->getOwningWorkstation()->getId()
            !== $this->customClass->getOwningWorkstation()->getId()) {
            throw new \DomainException('Product and custom class belong to different workstations.');
        }
        $this->product = $product;
        $this->ownerType = E_CustomClassOwnerType::Product;
        return $this;
    }
    
    // TRADE ITEM
    public function getTradeItem(): ?M_TradeItem { return $this->tradeItem; }
    public function setTradeItem(?M_TradeItem $tradeItem): self
    {
        if ($tradeItem !== null && $this->product !== null) {
            throw new \DomainException('Attachment cannot be attached to both a product and a trade item.');
        }
        if ($tradeItem === null) {
            $this->tradeItem = null;
            return $this;
        }
        if ($tradeItem->getOwningWorkstation()->getId()
            !== $this->customClass->getOwningWorkstation()->getId()) {
            throw new \DomainException('Trade item and custom class belong to different workstations.');
        }
        $this->tradeItem = $tradeItem;
        $this->ownerType = E_CustomClassOwnerType::TradeItem;
        return $this;
    }
    /** Convenience: whichever owner this attachment currently belongs to. */
    public function getOwnerId(): ?int
    {
        return $this->product?->getId() ?? $this->tradeItem?->getId();
    }
    public function getCustomClass(): M_CustomClassDefinition { return $this->customClass; }
    public function setCustomClass(M_CustomClassDefinition $c): self
    {
        if (isset($this->product) && $this->product !== null
            && $c->getOwningWorkstation()->getId() !== $this->product->getOwningWorkstation()->getId()) {
            throw new \DomainException('Custom class belongs to a different workstation than the product.');
        }
        $this->customClass = $c;
        return $this;
    }

    /** @return Collection<int, M_CustomFeatureValue> */
    public function getValues(): Collection { return $this->values; }

    public function getValueFor(M_CustomFeature $feature): ?M_CustomFeatureValue
    {
        foreach ($this->values as $v) {
            if ($v->getFeature()->getId() === $feature->getId()) {
                return $v;
            }
        }
        return null;
    }

    /**
     * Get or create the value row for a feature. Idempotent.
     */
    public function ensureValueFor(M_CustomFeature $feature): M_CustomFeatureValue
    {
        if ($feature->getCustomClass()->getId() !== $this->customClass->getId()) {
            throw new \DomainException('Feature does not belong to the attached custom class.');
        }
        $existing = $this->getValueFor($feature);
        if ($existing !== null) {
            return $existing;
        }
        $v = new M_CustomFeatureValue();
        $v->setFeature($feature);
        $this->addValue($v);
        return $v;
    }

    public function addValue(M_CustomFeatureValue $v): self
    {
        if ($v->getAttachment() !== $this) {
            $v->setAttachment($this);
        }
        if (!$this->values->contains($v)) {
            $this->values->add($v);
        }
        return $this;
    }

    public function removeValue(M_CustomFeatureValue $v): self
    {
        $this->values->removeElement($v);
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    /**
     * Whether all required features of the class have non-empty values.
     * Used by the publish gate.
     */
    public function hasAllRequiredFeaturesFilled(): bool
    {
        foreach ($this->customClass->getFeatures() as $feature) {
            if (!$feature->isRequired()) {
                continue;
            }
            $v = $this->getValueFor($feature);
            if ($v === null || !$v->isFilled()) {
                return false;
            }
        }
        return true;
    }

    /** @return string[] codes of required features still missing a value */
    public function getMissingRequiredFeatureCodes(): array
    {
        $missing = [];
        foreach ($this->customClass->getFeatures() as $feature) {
            if (!$feature->isRequired()) {
                continue;
            }
            $v = $this->getValueFor($feature);
            if ($v === null || !$v->isFilled()) {
                $missing[] = $feature->getCode();
            }
        }
        return $missing;
    }
}