<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Pricing;

use App\PIM\Domain\Enum\Pricing\E_VatType;
use App\PIM\Domain\Entity\TradeItem\M_TradeItem;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\Pricing\DoctrineTradeItemVatRepository::class)]
#[ORM\Table(name: 'trade_item_vat')]
##[ORM\Id] // composite — set on all 3 PK columns below
class M_TradeItemVat
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: M_TradeItem::class, inversedBy: 'vatRates')]
    #[ORM\JoinColumn(name: 'trade_item_id', referencedColumnName: 'trade_item_id', nullable: false, onDelete: 'CASCADE')]
    private ?M_TradeItem $tradeItem = null;

    #[ORM\Id]
    #[ORM\Column(name: 'country_code', type: Types::STRING, length: 2)]
    private string $countryCode = '';

    #[ORM\Id]
    #[ORM\Column(name: 'vat_code', type: Types::STRING, length: 20)]
    private string $vatCode = 'STANDARD';

    #[ORM\Column(name: 'vat_rate', type: Types::DECIMAL, precision: 5, scale: 2)]
    private string $vatRate = '0.00';

    #[ORM\Column(name: 'vat_type', type: Types::STRING, length: 16, enumType: E_VatType::class)]
    private E_VatType $vatType = E_VatType::Standard;

    public function getTradeItem(): ?M_TradeItem { return $this->tradeItem; }
    public function setTradeItem(M_TradeItem $t): self { $this->tradeItem = $t; return $this; }

    public function getCountryCode(): string { return $this->countryCode; }
    public function setCountryCode(string $code): self
    {
        $code = strtoupper($code);
        if (!preg_match('/^[A-Z]{2}$/', $code)) {
            throw new \DomainException('Country code must be a 2-letter ISO 3166-1 alpha-2 code.');
        }
        $this->countryCode = $code;
        return $this;
    }

    public function getVatCode(): string { return $this->vatCode; }
    public function setVatCode(string $code): self
    {
        $code = strtoupper(trim($code));
        if ($code === '' || strlen($code) > 20) {
            throw new \DomainException('VAT code must be 1–20 characters.');
        }
        $this->vatCode = $code;
        return $this;
    }

    public function getVatRate(): string { return $this->vatRate; }
    public function setVatRate(string|float $rate): self
    {
        $rate = (float) str_replace(',', '.', (string) $rate);
        if ($rate < 0 || $rate > 100) {
            throw new \DomainException('VAT rate must be between 0 and 100.');
        }
        $this->vatRate = number_format($rate, 2, '.', '');
        return $this;
    }

    public function getVatType(): E_VatType { return $this->vatType; }
    public function setVatType(E_VatType $t): self { $this->vatType = $t; return $this; }
}