<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\ApiToken;

use App\Domain\User\Entity\M_User;
use App\Domain\Workstation\Entity\M_Workstation;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\ApiToken\DoctrineApiTokenRepository::class)]
#[ORM\Table(name: 'api_tokens')]
#[ORM\UniqueConstraint(name: 'uniq_api_tokens_jti', columns: ['jti'])]
#[ORM\Index(name: 'idx_api_tokens_ws', columns: ['owning_workstation_id'])]
#[ORM\Index(name: 'idx_api_tokens_revoked', columns: ['revoked_at'])]
class M_ApiToken
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'token_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_Workstation::class)]
    #[ORM\JoinColumn(name: 'owning_workstation_id', referencedColumnName: 'workstation_id', nullable: false, onDelete: 'CASCADE')]
    private M_Workstation $owningWorkstation;

    #[ORM\ManyToOne(targetEntity: M_User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private M_User $user;

    #[ORM\Column(name: 'jti', type: Types::STRING, length: 36)]
    private string $jti = '';

    #[ORM\Column(name: 'token_name', type: Types::STRING, length: 255)]
    private string $name = '';

    #[ORM\Column(name: 'expires_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $expiresAt;

    #[ORM\Column(name: 'revoked_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $revokedAt = null;

    #[ORM\Column(name: 'last_used_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastUsedAt = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getOwningWorkstation(): M_Workstation { return $this->owningWorkstation; }
    public function assignOwningWorkstation(M_Workstation $ws): self { $this->owningWorkstation = $ws; return $this; }

    public function getUser(): M_User { return $this->user; }
    public function setUser(M_User $user): self { $this->user = $user; return $this; }

    public function getJti(): string { return $this->jti; }
    public function setJti(string $jti): self
    {
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $jti)) {
            throw new \DomainException('JTI must be a valid UUID v4.');
        }
        $this->jti = $jti;
        return $this;
    }

    public function getName(): string { return $this->name; }
    public function setName(string $name): self
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 255) {
            throw new \DomainException('Token name must be 1–255 characters.');
        }
        $this->name = $name;
        return $this;
    }

    public function getExpiresAt(): \DateTimeImmutable { return $this->expiresAt; }
    public function setExpiresAt(\DateTimeImmutable $d): self { $this->expiresAt = $d; return $this; }

    public function getRevokedAt(): ?\DateTimeImmutable { return $this->revokedAt; }
    public function isRevoked(): bool { return $this->revokedAt !== null; }

    public function revoke(): self
    {
        if ($this->revokedAt === null) {
            $this->revokedAt = new \DateTimeImmutable();
        }
        return $this;
    }

    public function getLastUsedAt(): ?\DateTimeImmutable { return $this->lastUsedAt; }
    public function markUsed(): self
    {
        $this->lastUsedAt = new \DateTimeImmutable();
        return $this;
    }

    public function isExpired(): bool
    {
        return $this->expiresAt <= new \DateTimeImmutable();
    }

    public function isActive(): bool
    {
        return !$this->isRevoked() && !$this->isExpired();
    }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}