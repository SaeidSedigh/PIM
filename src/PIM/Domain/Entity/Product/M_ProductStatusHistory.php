<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Product;

use App\PIM\Domain\Enum\Product\E_ProductStatus;
use App\Domain\User\Entity\M_User;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\DoctrineProductStatusHistoryRepository::class)]
#[ORM\Table(name: 'product_status_history')]
#[ORM\Index(name: 'idx_psh_product_changed', columns: ['product_id', 'changed_at'])]
class M_ProductStatusHistory
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'history_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_Product::class)]
    #[ORM\JoinColumn(name: 'product_id', referencedColumnName: 'product_id', nullable: false, onDelete: 'CASCADE')]
    private M_Product $product;

    #[ORM\Column(name: 'from_status', type: Types::STRING, length: 32, enumType: E_ProductStatus::class, nullable: true)]
    private ?E_ProductStatus $fromStatus = null;

    #[ORM\Column(name: 'status_code', type: Types::STRING, length: 32, enumType: E_ProductStatus::class)]
    private E_ProductStatus $toStatus;

    #[ORM\Column(name: 'internal_note', type: Types::STRING, length: 500, nullable: true)]
    private ?string $note = null;

    #[ORM\ManyToOne(targetEntity: M_User::class)]
    #[ORM\JoinColumn(name: 'changed_by_user_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?M_User $changedBy = null;

    #[ORM\Column(name: 'changed_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $changedAt;

    public function __construct()
    {
        $this->changedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getProduct(): M_Product { return $this->product; }
    public function setProduct(M_Product $p): self { $this->product = $p; return $this; }

    public function getFromStatus(): ?E_ProductStatus { return $this->fromStatus; }
    public function setFromStatus(?E_ProductStatus $s): self { $this->fromStatus = $s; return $this; }

    public function getToStatus(): E_ProductStatus { return $this->toStatus; }
    public function setToStatus(E_ProductStatus $s): self { $this->toStatus = $s; return $this; }

    public function getNote(): ?string { return $this->note; }
    public function setNote(?string $n): self
    {
        if ($n !== null && strlen($n) > 500) {
            throw new \DomainException('Note must be at most 500 characters.');
        }
        $this->note = $n !== null && $n !== '' ? $n : null;
        return $this;
    }

    public function getChangedBy(): ?M_User { return $this->changedBy; }
    public function setChangedBy(?M_User $u): self { $this->changedBy = $u; return $this; }

    public function getChangedAt(): \DateTimeImmutable { return $this->changedAt; }
}