<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Pricing;

use App\Domain\Workstation\Entity\M_Workstation;
use App\PIM\Domain\Entity\Channel\M_Channel;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\Pricing\DoctrinePriceListRepository::class)]
#[ORM\Table(name: 'price_lists')]
#[ORM\UniqueConstraint(name: 'uniq_price_list_ws_code', columns: ['owning_workstation_id', 'code'])]
#[ORM\Index(name: 'idx_price_list_ws_default', columns: ['owning_workstation_id', 'is_default'])]
class M_PriceList
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'price_list_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_Workstation::class)]
    #[ORM\JoinColumn(name: 'owning_workstation_id', referencedColumnName: 'workstation_id', nullable: false, onDelete: 'CASCADE')]
    private M_Workstation $owningWorkstation;

    #[ORM\Column(name: 'code', type: Types::STRING, length: 50)]
    private string $code = '';

    #[ORM\Column(name: 'name', type: Types::STRING, length: 255)]
    private string $name = '';

    #[ORM\Column(name: 'currency', type: Types::STRING, length: 3)]
    private string $currency = 'EUR';

    #[ORM\Column(name: 'country_code', type: Types::STRING, length: 2, nullable: true)]
    private ?string $countryCode = null;

    /**
     * Channel label — free-form for MVP. When a `channels` table ships,
     * this becomes a FK. Examples: "b2c", "b2b", "amazon", "partner".
     */
    #[ORM\ManyToOne(targetEntity: M_Channel::class)]
    #[ORM\JoinColumn(name: 'channel_id', referencedColumnName: 'channel_id', nullable: true, onDelete: 'SET NULL')]
    private ?M_Channel $channel = null;

    #[ORM\Column(name: 'is_default', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $isDefault = false;

    #[ORM\Column(name: 'is_active', type: Types::BOOLEAN, options: ['default' => true])]
    private bool $isActive = true;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getOwningWorkstation(): M_Workstation { return $this->owningWorkstation; }
    public function assignOwningWorkstation(M_Workstation $ws): self { $this->owningWorkstation = $ws; return $this; }

    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self
    {
        $code = strtoupper(trim($code));
        if (!preg_match('/^[A-Z0-9_\-]{1,50}$/', $code)) {
            throw new \DomainException('Price list code must be 1–50 uppercase characters (letters, digits, dash, underscore).');
        }
        $this->code = $code;
        return $this;
    }

    public function getName(): string { return $this->name; }
    public function setName(string $name): self
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 255) {
            throw new \DomainException('Price list name must be 1–255 characters.');
        }
        $this->name = $name;
        return $this;
    }

    public function getCurrency(): string { return $this->currency; }
    public function setCurrency(string $c): self
    {
        $c = strtoupper(trim($c));
        if (!preg_match('/^[A-Z]{3}$/', $c)) {
            throw new \DomainException('Currency must be a 3-letter ISO 4217 code (e.g. EUR, USD, GBP).');
        }
        $this->currency = $c;
        return $this;
    }

    public function getCountryCode(): ?string { return $this->countryCode; }
    public function setCountryCode(?string $code): self
    {
        if ($code !== null && $code !== '') {
            $code = strtoupper($code);
            if (!preg_match('/^[A-Z]{2}$/', $code)) {
                throw new \DomainException('Country code must be a 2-letter ISO 3166-1 alpha-2 code.');
            }
            $this->countryCode = $code;
        } else {
            $this->countryCode = null;
        }
        return $this;
    }

    
    public function getChannel(): ?M_Channel { return $this->channel; }
    public function setChannel(?M_Channel $c): self
    {
        if ($c !== null && $c->getOwningWorkstation()->getId() !== $this->owningWorkstation->getId()) {
            throw new \DomainException('Channel belongs to a different workstation than the price list.');
        }
        $this->channel = $c;
        return $this;
    }
    public function isDefault(): bool { return $this->isDefault; }
    public function setIsDefault(bool $v): self { $this->isDefault = $v; return $this; }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $v): self { $this->isActive = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}