<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Brand;

use App\PIM\Domain\Entity\Manufacturer\M_Manufacturer;
use App\Domain\Workstation\Entity\M_Workstation;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use App\PIM\Infrastructure\Persistence\Doctrine\Repository\Brand\DoctrineBrandRepository;
#[ORM\Entity(repositoryClass: DoctrineBrandRepository::class)]
#[ORM\Table(name: 'brands')]
#[ORM\UniqueConstraint(name: 'uniq_brand_ws_name', columns: ['owning_workstation_id', 'name'])]
#[ORM\Index(name: 'idx_brand_ws_manufacturer', columns: ['owning_workstation_id', 'owner_manufacturer_id'])]
class M_Brand
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'brand_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_Workstation::class)]
    #[ORM\JoinColumn(name: 'owning_workstation_id', referencedColumnName: 'workstation_id', nullable: false, onDelete: 'CASCADE')]
    private M_Workstation $owningWorkstation;

    #[ORM\Column(name: 'name', type: Types::STRING, length: 255)]
    private string $name = '';

    #[ORM\ManyToOne(targetEntity: M_Manufacturer::class)]
    #[ORM\JoinColumn(name: 'owner_manufacturer_id', referencedColumnName: 'manufacturer_id', nullable: false, onDelete: 'RESTRICT')]
    private M_Manufacturer $manufacturer;

    /** MVP: logo by URL. Will become FK to attachments in Epic 4. */
    #[ORM\Column(name: 'logo_url', type: Types::STRING, length: 2048, nullable: true)]
    private ?string $logoUrl = null;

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
    public function assignOwningWorkstation(M_Workstation $ws): self
    {
        $this->owningWorkstation = $ws;
        return $this;
    }

    public function getName(): string { return $this->name; }
    public function setName(string $name): self
    {
        $name = trim($name);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 255) {
            throw new \DomainException('Brand name must be 2–255 characters.');
        }
        $this->name = $name;
        return $this;
    }

    public function getManufacturer(): M_Manufacturer { return $this->manufacturer; }
    public function setManufacturer(M_Manufacturer $m): self
    {
        if ($m->getOwningWorkstation()->getId() !== $this->owningWorkstation->getId()) {
            throw new \DomainException('Brand and manufacturer must belong to the same workstation.');
        }
        $this->manufacturer = $m;
        return $this;
    }

    public function getLogoUrl(): ?string { return $this->logoUrl; }
    public function setLogoUrl(?string $url): self
    {
        if ($url !== null && $url !== '' && strlen($url) > 2048) {
            throw new \DomainException('Logo URL must be at most 2048 characters.');
        }
        $this->logoUrl = $url !== '' ? $url : null;
        return $this;
    }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $v): self { $this->isActive = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}