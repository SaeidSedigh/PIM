<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\CustomClass;

use App\Domain\Workstation\Entity\M_Workstation;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\CustomClass\DoctrineCustomClassRepository::class)]
#[ORM\Table(name: 'custom_class_definitions')]
#[ORM\UniqueConstraint(name: 'uniq_custom_class_ws_code', columns: ['owning_workstation_id', 'code'])]
#[ORM\Index(name: 'idx_custom_class_ws_active', columns: ['owning_workstation_id', 'is_deprecated'])]
class M_CustomClassDefinition
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'class_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_Workstation::class)]
    #[ORM\JoinColumn(name: 'owning_workstation_id', referencedColumnName: 'workstation_id', nullable: false, onDelete: 'CASCADE')]
    private M_Workstation $owningWorkstation;

    #[ORM\Column(name: 'code', type: Types::STRING, length: 100)]
    private string $code = '';

    #[ORM\Column(name: 'name', type: Types::STRING, length: 255)]
    private string $name = '';

    #[ORM\Column(name: 'description', type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    /** Deprecated classes cannot be attached to new products but existing attachments stay valid. */
    #[ORM\Column(name: 'is_deprecated', type: Types::BOOLEAN, options: ['default' => false])]
    private bool $isDeprecated = false;

    /** @var Collection<int, M_CustomFeature> */
    #[ORM\OneToMany(
        targetEntity: M_CustomFeature::class,
        mappedBy: 'customClass',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    #[ORM\OrderBy(['sortOrder' => 'ASC', 'id' => 'ASC'])]
    private Collection $features;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->features = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getOwningWorkstation(): M_Workstation { return $this->owningWorkstation; }
    public function assignOwningWorkstation(M_Workstation $ws): self
    {
        $this->owningWorkstation = $ws;
        return $this;
    }

    public function getCode(): string { return $this->code; }
    public function setCode(string $code): self
    {
        $code = strtoupper(trim($code));
        if (!preg_match('/^[A-Z0-9_\-]{1,100}$/', $code)) {
            throw new \DomainException('Class code must be 1–100 characters: uppercase letters, digits, dash, underscore.');
        }
        $this->code = $code;
        return $this;
    }

    public function getName(): string { return $this->name; }
    public function setName(string $name): self
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 255) {
            throw new \DomainException('Class name must be 1–255 characters.');
        }
        $this->name = $name;
        return $this;
    }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $d): self { $this->description = $d ?: null; return $this; }

    public function isDeprecated(): bool { return $this->isDeprecated; }
    public function setIsDeprecated(bool $v): self { $this->isDeprecated = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    /** @return Collection<int, M_CustomFeature> */
    public function getFeatures(): Collection { return $this->features; }

    public function addFeature(M_CustomFeature $feature): self
    {
        if ($feature->getCustomClass() !== $this) {
            $feature->setCustomClass($this);
        }
        if (!$this->features->contains($feature)) {
            $this->features->add($feature);
        }
        return $this;
    }

    public function removeFeature(M_CustomFeature $feature): self
    {
        $this->features->removeElement($feature);
        return $this;
    }

    public function getFeatureByCode(string $code): ?M_CustomFeature
    {
        foreach ($this->features as $f) {
            if ($f->getCode() === $code) {
                return $f;
            }
        }
        return null;
    }

    /** Count of currently-attached products/trade items — populated by the repository when needed. */
    public function getAttachmentCount(): int
    {
        // Not stored; caller queries the attachments repository.
        // Provided here as a placeholder for future denormalization.
        return 0;
    }
}