<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Pricing;

use App\PIM\Domain\Entity\TradeItem\M_TradeItem;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\Pricing\DoctrineTradeItemPriceRepository::class)]
#[ORM\Table(name: 'trade_item_prices')]
#[ORM\UniqueConstraint(name: 'uniq_tip_trade_item_price_list', columns: ['trade_item_id', 'price_list_id'])]
#[ORM\Index(name: 'idx_tip_trade_item', columns: ['trade_item_id'])]
#[ORM\Index(name: 'idx_tip_price_list', columns: ['price_list_id'])]
#[ORM\Index(name: 'idx_tip_dates', columns: ['price_start_date', 'price_end_date'])]
class M_TradeItemPrice
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'price_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_TradeItem::class, inversedBy: 'prices')]
    #[ORM\JoinColumn(name: 'trade_item_id', referencedColumnName: 'trade_item_id', nullable: false, onDelete: 'CASCADE')]
    private M_TradeItem $tradeItem;

    #[ORM\ManyToOne(targetEntity: M_PriceList::class)]
    #[ORM\JoinColumn(name: 'price_list_id', referencedColumnName: 'price_list_id', nullable: false, onDelete: 'RESTRICT')]
    private M_PriceList $priceList;

    #[ORM\Column(name: 'external_price_id', type: Types::STRING, length: 100, nullable: true)]
    private ?string $externalPriceId = null;

    #[ORM\Column(name: 'price_start_date', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $startDate = null;

    #[ORM\Column(name: 'price_end_date', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $endDate = null;

    #[ORM\Column(name: 'gross_price', type: Types::DECIMAL, precision: 12, scale: 4, nullable: true)]
    private ?string $grossPrice = null;

    #[ORM\Column(name: 'net_price', type: Types::DECIMAL, precision: 12, scale: 4, nullable: true)]
    private ?string $netPrice = null;

    #[ORM\Column(name: 'suggested_price', type: Types::DECIMAL, precision: 12, scale: 4, nullable: true)]
    private ?string $suggestedPrice = null;

    #[ORM\Column(name: 'price_base', type: Types::DECIMAL, precision: 12, scale: 4, nullable: true)]
    private ?string $priceBase = null;

    #[ORM\Column(name: 'price_base_uom', type: Types::STRING, length: 20, nullable: true)]
    private ?string $priceBaseUom = null;

    #[ORM\Column(name: 'price_on_request', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $priceOnRequest = false;

    #[ORM\Column(name: 'expires_in_days', type: Types::INTEGER, nullable: true)]
    private ?int $expiresInDays = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public function getId(): ?int { return $this->id; }

    public function getTradeItem(): M_TradeItem { return $this->tradeItem; }
    public function setTradeItem(M_TradeItem $t): self { $this->tradeItem = $t; return $this; }

    public function getPriceList(): M_PriceList { return $this->priceList; }
    public function setPriceList(M_PriceList $p): self
    {
        if ($this->tradeItem->getOwningWorkstation()->getId() !== $p->getOwningWorkstation()->getId()) {
            throw new \DomainException('Price list belongs to a different workstation than the trade item.');
        }
        $this->priceList = $p;
        return $this;
    }

    public function getExternalPriceId(): ?string { return $this->externalPriceId; }
    public function setExternalPriceId(?string $v): self { $this->externalPriceId = $v ?: null; $this->touch(); return $this; }

    public function getStartDate(): ?\DateTimeImmutable { return $this->startDate; }
    public function setStartDate(?\DateTimeImmutable $d): self { $this->startDate = $d; $this->touch(); return $this; }

    public function getEndDate(): ?\DateTimeImmutable { return $this->endDate; }
    public function setEndDate(?\DateTimeImmutable $d): self
    {
        if ($d !== null && $this->startDate !== null && $d < $this->startDate) {
            throw new \DomainException('Price end date cannot be before start date.');
        }
        $this->endDate = $d;
        $this->touch();
        return $this;
    }

    public function getGrossPrice(): ?string { return $this->grossPrice; }
    public function setGrossPrice(?string $v): self { $this->grossPrice = $this->nullDecimal($v); $this->touch(); return $this; }

    public function getNetPrice(): ?string { return $this->netPrice; }
    public function setNetPrice(?string $v): self { $this->netPrice = $this->nullDecimal($v); $this->touch(); return $this; }

    public function getSuggestedPrice(): ?string { return $this->suggestedPrice; }
    public function setSuggestedPrice(?string $v): self { $this->suggestedPrice = $this->nullDecimal($v); $this->touch(); return $this; }

    public function getPriceBase(): ?string { return $this->priceBase; }
    public function setPriceBase(?string $v): self { $this->priceBase = $this->nullDecimal($v); $this->touch(); return $this; }

    public function getPriceBaseUom(): ?string { return $this->priceBaseUom; }
    public function setPriceBaseUom(?string $v): self { $this->priceBaseUom = $v ?: null; $this->touch(); return $this; }

    public function isPriceOnRequest(): bool { return $this->priceOnRequest; }
    public function setPriceOnRequest(bool $v): self { $this->priceOnRequest = $v; $this->touch(); return $this; }

    public function getExpiresInDays(): ?int { return $this->expiresInDays; }
    public function setExpiresInDays(?int $v): self { $this->expiresInDays = $v; $this->touch(); return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }

    /** True if this price is currently in effect (started, not ended). */
    public function isCurrentlyActive(): bool
    {
        $now = new \DateTimeImmutable('today');
        if ($this->startDate !== null && $this->startDate > $now) {
            return false;
        }
        if ($this->endDate !== null && $this->endDate < $now) {
            return false;
        }
        return true;
    }

    /** True if a price value exists (either gross or net, or on-request). */
    public function hasValue(): bool
    {
        return $this->priceOnRequest
            || $this->grossPrice !== null
            || $this->netPrice !== null;
    }

    private function touch(): void { $this->updatedAt = new \DateTimeImmutable(); }

    private function nullDecimal(?string $v): ?string
    {
        if ($v === null || $v === '') { return null; }
        $v = str_replace(',', '.', $v);
        if (!is_numeric($v)) {
            throw new \DomainException(sprintf('Numeric value expected, got "%s".', $v));
        }
        if ((float) $v < 0) {
            throw new \DomainException('Price cannot be negative.');
        }
        return $v;
    }
}