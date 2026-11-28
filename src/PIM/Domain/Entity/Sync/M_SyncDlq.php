<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Sync;

use App\PIM\Domain\Entity\Channel\M_Channel;
use App\PIM\Domain\Entity\Product\M_Product;
use App\Domain\User\Entity\M_User;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\Sync\DoctrineSyncDlqRepository::class)]
#[ORM\Table(name: 'sync_dlq')]
#[ORM\Index(name: 'idx_dlq_product_channel', columns: ['product_id', 'channel_id'])]
#[ORM\Index(name: 'idx_dlq_resolved', columns: ['resolved_at'])]
#[ORM\Index(name: 'idx_dlq_failed', columns: ['first_failed_at'])]
class M_SyncDlq
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'dlq_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_Product::class)]
    #[ORM\JoinColumn(name: 'product_id', referencedColumnName: 'product_id', nullable: false, onDelete: 'CASCADE')]
    private M_Product $product;

    #[ORM\ManyToOne(targetEntity: M_Channel::class)]
    #[ORM\JoinColumn(name: 'channel_id', referencedColumnName: 'channel_id', nullable: false, onDelete: 'CASCADE')]
    private M_Channel $channel;

    #[ORM\Column(name: 'payload', type: Types::JSON)]
    private array $payload = [];

    #[ORM\Column(name: 'error_message', type: Types::TEXT)]
    private string $errorMessage = '';

    #[ORM\Column(name: 'first_failed_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $firstFailedAt;

    #[ORM\Column(name: 'retry_count', type: Types::INTEGER, options: ['default' => 0])]
    private int $retryCount = 0;

    #[ORM\Column(name: 'last_retried_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastRetriedAt = null;

    #[ORM\Column(name: 'resolved_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $resolvedAt = null;

    #[ORM\ManyToOne(targetEntity: M_User::class)]
    #[ORM\JoinColumn(name: 'resolved_by_user_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?M_User $resolvedBy = null;

    public function __construct()
    {
        $this->firstFailedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getProduct(): M_Product { return $this->product; }
    public function setProduct(M_Product $p): self { $this->product = $p; return $this; }

    public function getChannel(): M_Channel { return $this->channel; }
    public function setChannel(M_Channel $c): self { $this->channel = $c; return $this; }

    public function getPayload(): array { return $this->payload; }
    public function setPayload(array $payload): self { $this->payload = $payload; return $this; }

    public function getErrorMessage(): string { return $this->errorMessage; }
    public function setErrorMessage(string $msg): self { $this->errorMessage = mb_substr($msg, 0, 5000); return $this; }

    public function getFirstFailedAt(): \DateTimeImmutable { return $this->firstFailedAt; }

    public function getRetryCount(): int { return $this->retryCount; }
    public function incrementRetry(): self { $this->retryCount++; $this->lastRetriedAt = new \DateTimeImmutable(); return $this; }

    public function getLastRetriedAt(): ?\DateTimeImmutable { return $this->lastRetriedAt; }

    public function isResolved(): bool { return $this->resolvedAt !== null; }
    public function getResolvedAt(): ?\DateTimeImmutable { return $this->resolvedAt; }
    public function getResolvedBy(): ?M_User { return $this->resolvedBy; }

    public function resolve(?M_User $by = null): self
    {
        $this->resolvedAt = new \DateTimeImmutable();
        $this->resolvedBy = $by;
        return $this;
    }

    public function reopen(): self
    {
        $this->resolvedAt = null;
        $this->resolvedBy = null;
        return $this;
    }
}