<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Channel;

use App\PIM\Domain\Enum\Channel\E_ChannelType;
use App\Domain\Workstation\Entity\M_Workstation;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\Channel\DoctrineChannelRepository::class)]
#[ORM\Table(name: 'channels')]
#[ORM\UniqueConstraint(name: 'uniq_channel_ws_code', columns: ['owning_workstation_id', 'code'])]
#[ORM\Index(name: 'idx_channel_ws_active', columns: ['owning_workstation_id', 'is_active'])]
class M_Channel
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'channel_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_Workstation::class)]
    #[ORM\JoinColumn(name: 'owning_workstation_id', referencedColumnName: 'workstation_id', nullable: false, onDelete: 'CASCADE')]
    private M_Workstation $owningWorkstation;

    #[ORM\Column(name: 'code', type: Types::STRING, length: 50)]
    private string $code = '';

    #[ORM\Column(name: 'name', type: Types::STRING, length: 255)]
    private string $name = '';

    #[ORM\Column(name: 'type', type: Types::STRING, length: 32, enumType: E_ChannelType::class)]
    private E_ChannelType $type = E_ChannelType::Web;

    #[ORM\Column(name: 'base_url', type: Types::STRING, length: 500, nullable: true)]
    private ?string $baseUrl = null;

    #[ORM\Column(name: 'sort_order', type: Types::INTEGER, options: ['default' => 0])]
    private int $sortOrder = 0;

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
        $code = strtolower(trim($code));
        if (!preg_match('/^[a-z0-9_\-]{2,50}$/', $code)) {
            throw new \DomainException('Channel code must be 2–50 lowercase characters (letters, digits, dash, underscore).');
        }
        $this->code = $code;
        return $this;
    }

    public function getName(): string { return $this->name; }
    public function setName(string $name): self
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 255) {
            throw new \DomainException('Channel name must be 1–255 characters.');
        }
        $this->name = $name;
        return $this;
    }

    public function getType(): E_ChannelType { return $this->type; }
    public function setType(E_ChannelType $t): self { $this->type = $t; return $this; }

    public function getBaseUrl(): ?string { return $this->baseUrl; }
    public function setBaseUrl(?string $url): self
    {
        if ($url !== null && $url !== '') {
            if (strlen($url) > 500) {
                throw new \DomainException('Base URL must be at most 500 characters.');
            }
            if (filter_var($url, FILTER_VALIDATE_URL) === false) {
                throw new \DomainException('Base URL is not a valid URL.');
            }
            $this->baseUrl = $url;
        } else {
            $this->baseUrl = null;
        }
        return $this;
    }

    public function getSortOrder(): int { return $this->sortOrder; }
    public function setSortOrder(int $v): self { $this->sortOrder = $v; return $this; }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $v): self { $this->isActive = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}