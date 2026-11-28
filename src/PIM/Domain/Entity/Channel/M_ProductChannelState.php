<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Channel;

use App\PIM\Domain\Enum\Channel\E_ChannelSyncStatus;
use App\PIM\Domain\Entity\Product\M_Product;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\Channel\DoctrineProductChannelStateRepository::class)]
#[ORM\Table(name: 'product_channel_state')]
#[ORM\UniqueConstraint(name: 'uniq_pcs_product_channel', columns: ['product_id', 'channel_id'])]
#[ORM\Index(name: 'idx_pcs_channel_sync', columns: ['channel_id', 'sync_status'])]
#[ORM\Index(name: 'idx_pcs_product', columns: ['product_id'])]
class M_ProductChannelState
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'state_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_Product::class, inversedBy: 'channelStates')]
    #[ORM\JoinColumn(name: 'product_id', referencedColumnName: 'product_id', nullable: false, onDelete: 'CASCADE')]
    private M_Product $product;

    #[ORM\ManyToOne(targetEntity: M_Channel::class)]
    #[ORM\JoinColumn(name: 'channel_id', referencedColumnName: 'channel_id', nullable: false, onDelete: 'CASCADE')]
    private M_Channel $channel;

    #[ORM\Column(name: 'external_id', type: Types::STRING, length: 100, nullable: true)]
    private ?string $externalId = null;

    #[ORM\Column(name: 'sync_status', type: Types::STRING, length: 16, enumType: E_ChannelSyncStatus::class, options: ['default' => 'PENDING'])]
    private E_ChannelSyncStatus $syncStatus = E_ChannelSyncStatus::Pending;

    #[ORM\Column(name: 'last_synced_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastSyncedAt = null;

    #[ORM\Column(name: 'last_error', type: Types::TEXT, nullable: true)]
    private ?string $lastError = null;

    #[ORM\Column(name: 'retry_count', type: Types::SMALLINT, options: ['default' => 0])]
    private int $retryCount = 0;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public function getId(): ?int { return $this->id; }

    public function getProduct(): M_Product { return $this->product; }
    public function setProduct(M_Product $p): self { $this->product = $p; return $this; }

    public function getChannel(): M_Channel { return $this->channel; }
    public function setChannel(M_Channel $c): self
    {
        if ($c->getOwningWorkstation()->getId() !== $this->product->getOwningWorkstation()->getId()) {
            throw new \DomainException('Channel belongs to a different workstation than the product.');
        }
        $this->channel = $c;
        return $this;
    }

    public function getExternalId(): ?string { return $this->externalId; }
    public function setExternalId(?string $v): self { $this->externalId = $v ?: null; $this->touch(); return $this; }

    public function getSyncStatus(): E_ChannelSyncStatus { return $this->syncStatus; }
    public function setSyncStatus(E_ChannelSyncStatus $s): self { $this->syncStatus = $s; $this->touch(); return $this; }

    public function getLastSyncedAt(): ?\DateTimeImmutable { return $this->lastSyncedAt; }
    public function markSynced(?string $externalId = null): self
    {
        $this->syncStatus = E_ChannelSyncStatus::Synced;
        $this->lastSyncedAt = new \DateTimeImmutable();
        $this->lastError = null;
        $this->retryCount = 0;
        if ($externalId !== null) {
            $this->externalId = $externalId;
        }
        $this->touch();
        return $this;
    }

    public function getLastError(): ?string { return $this->lastError; }
    public function markFailed(string $error): self
    {
        $this->syncStatus = E_ChannelSyncStatus::Failed;
        $this->lastError = mb_substr($error, 0, 2000);
        $this->retryCount++;
        $this->touch();
        return $this;
    }

    public function markDrifted(): self
    {
        $this->syncStatus = E_ChannelSyncStatus::Drifted;
        $this->touch();
        return $this;
    }

    public function getRetryCount(): int { return $this->retryCount; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }

    private function touch(): void { $this->updatedAt = new \DateTimeImmutable(); }
}