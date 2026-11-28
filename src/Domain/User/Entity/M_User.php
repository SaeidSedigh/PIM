<?php

declare(strict_types=1);

namespace App\Domain\User\Entity;

use App\Domain\User\Enum\E_WorkstationRole;
#use App\Domain\User\Repository\I_UserRepository;
use App\Infrastructure\Persistence\Doctrine\Repository\DoctrineUserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use App\Domain\Workstation\Entity\M_Workstation;


##[ORM\Entity(repositoryClass: I_UserRepository::class)]
#[ORM\Entity(repositoryClass: DoctrineUserRepository::class)]
#[ORM\Table(name: 'workstation_user')]
#[ORM\UniqueConstraint(name: 'uniq_app_user_username', columns: ['username'])]
#[ORM\UniqueConstraint(name: 'uniq_app_user_api_key_hash', columns: ['api_key_hash'])]
#[ORM\Index(name: 'idx_ws_user_workstation', columns: ['work_station_id'])]
class M_User implements UserInterface, PasswordAuthenticatedUserInterface
{
    /** 0 = head of a workstation (created by God). >0 = head's id. */
    public const HEAD_WORKSTATION_ID = 0;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 180)]
    private string $username = '';

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $password = null;

    #[ORM\Column(name:"api_key_hash",type: Types::STRING, length: 64, nullable: true)]
    private ?string $apiKeyHash = null;

    /** @var string[] */
    #[ORM\Column(type: Types::JSON)]
    private array $roles = [];

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $isActive = true;

    #[ORM\ManyToOne(targetEntity: M_Workstation::class, inversedBy: 'members')]
    #[ORM\JoinColumn(name: 'work_station_id', referencedColumnName: 'workstation_id', nullable: true, onDelete: 'SET NULL')]
    private ?M_Workstation $workstation = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastLoginAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    /* ---------- identity ---------- */

    public function getUsername(): string { return $this->username; }

    public function setUsername(string $username): self
    {
        $this->username = $username;
        return $this;
    }

    public function getUserIdentifier(): string { return $this->username; }

    /* ---------- password / api key ---------- */

    public function getPassword(): ?string { return $this->password; }
    public function setPassword(?string $password): self
    {
        $this->password = $password;
        return $this;
    }

    public function getApiKeyHash(): ?string { return $this->apiKeyHash; }
    public function setApiKeyHash(?string $hash): self
    {
        $this->apiKeyHash = $hash;
        return $this;
    }

    /* ---------- roles ---------- */

    public function getRoles(): array { return array_values(array_unique($this->roles)); }

    public function addRole(E_WorkstationRole $role): self
    {
        if (!in_array($role->value, $this->roles, true)) {
            $this->roles[] = $role->value;
        }
        return $this;
    }

    public function hasRole(E_WorkstationRole $role): bool
    {
        return in_array($role->value, $this->roles, true);
    }

    /* ---------- active state ---------- */

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $v): self { $this->isActive = $v; return $this; }

    /**
     * Only the application service should call this.
     * 0 → head, >0 → sub-user of that head id.
     */
    public function assignWorkstation(?M_Workstation $workstation): self
    {
        $this->workstation = $workstation;
        return $this;
    }
    public function getWorkstation(): ?M_Workstation { return $this->workstation; }

    public function getWorkStationId(): ?int
    {
        return $this->workstation?->getId();
    }
    public function isHead(): bool
    {
        return $this->workstation !== null && $this->workstation->isHead($this);
    }

    /* ---------- timestamps ---------- */

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getLastLoginAt(): ?\DateTimeImmutable { return $this->lastLoginAt; }
    public function setLastLoginAt(?\DateTimeImmutable $v): self
    {
        $this->lastLoginAt = $v;
        return $this;
    }

    public function eraseCredentials(): void {}
}