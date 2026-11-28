<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Manufacturer;

use App\Domain\Workstation\Entity\M_Workstation;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use App\PIM\Infrastructure\Persistence\Doctrine\Repository\Brand\DoctrineManufacturerRepository;

#[ORM\Entity(repositoryClass: DoctrineManufacturerRepository::class)]
#[ORM\Table(name: 'manufacturers')]
#[ORM\UniqueConstraint(name: 'uniq_manufacturer_ws_name', columns: ['owning_workstation_id', 'name'])]
#[ORM\Index(name: 'idx_manufacturer_ws_active', columns: ['owning_workstation_id', 'is_active'])]
class M_Manufacturer
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'manufacturer_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_Workstation::class)]
    #[ORM\JoinColumn(name: 'owning_workstation_id', referencedColumnName: 'workstation_id', nullable: false, onDelete: 'CASCADE')]
    private M_Workstation $owningWorkstation;

    #[ORM\Column(name: 'name', type: Types::STRING, length: 255)]
    private string $name = '';

    #[ORM\Column(name: 'country_code', type: Types::STRING, length: 2, nullable: true)]
    private ?string $countryCode = null;

    #[ORM\Column(name: 'external_id', type: Types::STRING, length: 100, nullable: true)]
    private ?string $externalId = null;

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
            throw new \DomainException('Manufacturer name must be 2–255 characters.');
        }
        $this->name = $name;
        return $this;
    }

    public function getCountryCode(): ?string { return $this->countryCode; }
    public function setCountryCode(?string $code): self
    {
        if ($code !== null && $code !== '') {
            $code = strtoupper($code);
            if (!preg_match('/^[A-Z]{2}$/', $code)) {
                throw new \DomainException('Country code must be 2 uppercase ISO-3166-1 alpha-2 letters.');
            }
            $this->countryCode = $code;
        } else {
            $this->countryCode = null;
        }
        return $this;
    }

    public function getExternalId(): ?string { return $this->externalId; }
    public function setExternalId(?string $id): self
    {
        if ($id !== null && strlen($id) > 100) {
            throw new \DomainException('External ID must be at most 100 characters.');
        }
        $this->externalId = $id !== '' ? $id : null;
        return $this;
    }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $v): self { $this->isActive = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}