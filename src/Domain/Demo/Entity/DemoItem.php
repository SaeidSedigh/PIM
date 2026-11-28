<?php

declare(strict_types=1);

namespace App\Domain\Demo\Entity;

use App\Domain\Workstation\Entity\M_Workstation;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'demo_items')]
#[ORM\Index(name: 'idx_demo_items_ws', columns: ['owning_workstation_id'])]
class DemoItem
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 100)]
    private string $label = '';

    #[ORM\ManyToOne(targetEntity: M_Workstation::class)]
    #[ORM\JoinColumn(
        name: 'owning_workstation_id',
        referencedColumnName: 'workstation_id',
        nullable: false,
        onDelete: 'CASCADE',
    )]
    private ?M_Workstation $owningWorkstation = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getLabel(): string { return $this->label; }
    public function setLabel(string $label): self
    {
        $this->label = $label;
        return $this;
    }

    public function getOwningWorkstation(): ?M_Workstation { return $this->owningWorkstation; }
    public function setOwningWorkstation(M_Workstation $workstation): self
    {
        $this->owningWorkstation = $workstation;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}