<?php

declare(strict_types=1);

namespace App\Domain\Workstation\Entity;

use App\Domain\User\Entity\M_User;
use App\Domain\Workstation\Repository\I_WorkstationRepository;
use App\Infrastructure\Persistence\Doctrine\Repository\DoctrineWorkstationRepository;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

##[ORM\Entity(repositoryClass: I_WorkstationRepository::class)]
#[ORM\Entity(repositoryClass: DoctrineWorkstationRepository::class)]
#[ORM\Table(name: 'workstations')]
#[ORM\Index(name: 'idx_ws_active', columns: ['is_active'])]
#[ORM\Index(name: 'idx_ws_parent', columns: ['parent_id'])]
class M_Workstation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'workstation_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\Column(name: 'name', type: Types::STRING, length: 255)]
    private string $name;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'children')]
    #[ORM\JoinColumn(name: 'parent_id', referencedColumnName: 'workstation_id', nullable: true, onDelete: 'SET NULL')]
    private ?self $parent = null;

    /** @var Collection<int, self> */
    #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'parent')]
    private Collection $children;

    #[ORM\OneToOne(targetEntity: M_User::class)]
    #[ORM\JoinColumn(name: 'head_user_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?M_User $headUser = null;

    /** @var Collection<int, M_User> */
    #[ORM\OneToMany(targetEntity: M_User::class, mappedBy: 'workstation')]
    private Collection $members;

    #[ORM\Column(name: 'is_active', type: Types::BOOLEAN, options: ['default' => true])]
    private bool $isActive = true;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->children = new ArrayCollection();
        $this->members  = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getName(): string { return $this->name; }
    public function rename(string $name): self
    {
        if (trim($name) === '') {
            throw new \DomainException('Workstation name cannot be empty.');
        }
        $this->name = $name;
        return $this;
    }

    public function getParent(): ?self { return $this->parent; }
    public function setParent(?self $parent): self { $this->parent = $parent; return $this; }

    public function getHeadUser(): ?M_User { return $this->headUser; }
    public function assignHead(?M_User $user): self
    {
        // A user can head at most one workstation.
        if ($user !== null && $user->getWorkStationId() !== $this->id && $user->getWorkStationId() !== null) {
            throw new \DomainException('A user cannot head more than one workstation.');
        }
        $this->headUser = $user;
        return $this;
    }

    public function isHead(M_User $user): bool
    {
        return $this->headUser !== null && $this->headUser->getId() === $user->getId();
    }

    public function isActive(): bool { return $this->isActive; }
    public function activate(): self { $this->isActive = true; return $this; }
    public function deactivate(): self { $this->isActive = false; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}