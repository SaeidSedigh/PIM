<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\Etim;

use App\PIM\Domain\Enum\Etim\E_EtimClassType;
use App\PIM\Domain\Entity\Product\M_Product;
use App\Domain\Workstation\Entity\M_Workstation;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \App\PIM\Infrastructure\Persistence\Doctrine\Repository\Etim\DoctrineEtimClassRepository::class)]
#[ORM\Table(name: 'etim_classes')]
#[ORM\UniqueConstraint(name: 'uniq_etim_product_class', columns: ['product_id', 'class_code'])]
#[ORM\Index(name: 'idx_etim_product', columns: ['product_id'])]
#[ORM\Index(name: 'idx_etim_ws', columns: ['owning_workstation_id'])]
class M_EtimClass
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'etim_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_Product::class, inversedBy: 'etimClasses')]
    #[ORM\JoinColumn(name: 'product_id', referencedColumnName: 'product_id', nullable: false, onDelete: 'CASCADE')]
    private M_Product $product;

    #[ORM\ManyToOne(targetEntity: M_Workstation::class)]
    #[ORM\JoinColumn(name: 'owning_workstation_id', referencedColumnName: 'workstation_id', nullable: false, onDelete: 'CASCADE')]
    private M_Workstation $owningWorkstation;

    #[ORM\Column(name: 'class_code', type: Types::STRING, length: 20)]
    private string $classCode = '';

    #[ORM\Column(name: 'class_type', type: Types::STRING, length: 16, enumType: E_EtimClassType::class)]
    private E_EtimClassType $classType = E_EtimClassType::Regular;

    // AFTER — quoted-safe column name; PHP property unchanged
    #[ORM\Column(name: 'etim_release', type: Types::STRING, length: 20)]
    private string $release = '';

    #[ORM\Column(name: 'class_version', type: Types::INTEGER, options: ['default' => 1])]
    private int $classVersion = 1;

    #[ORM\Column(name: 'group_code', type: Types::STRING, length: 20)]
    private string $groupCode = '';

    /** @var Collection<int, M_EtimFeature> */
    #[ORM\OneToMany(
        targetEntity: M_EtimFeature::class,
        mappedBy: 'etimClass',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    #[ORM\OrderBy(['sortOrder' => 'ASC', 'id' => 'ASC'])]
    private Collection $features;

    /** @var Collection<int, M_EtimClassTranslation> */
    #[ORM\OneToMany(
        targetEntity: M_EtimClassTranslation::class,
        mappedBy: 'etimClass',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $classTranslations;

    /** @var Collection<int, M_EtimGroupTranslation> */
    #[ORM\OneToMany(
        targetEntity: M_EtimGroupTranslation::class,
        mappedBy: 'etimClass',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    private Collection $groupTranslations;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->features = new ArrayCollection();
        $this->classTranslations = new ArrayCollection();
        $this->groupTranslations = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getProduct(): M_Product { return $this->product; }
    public function setProduct(M_Product $p): self
    {
        if (isset($this->owningWorkstation)
            && $p->getOwningWorkstation()->getId() !== $this->owningWorkstation->getId()) {
            throw new \DomainException('Product belongs to a different workstation.');
        }
        $this->product = $p;
        if (!isset($this->owningWorkstation)) {
            $this->owningWorkstation = $p->getOwningWorkstation();
        }
        return $this;
    }

    public function getOwningWorkstation(): M_Workstation { return $this->owningWorkstation; }
    public function assignOwningWorkstation(M_Workstation $ws): self { $this->owningWorkstation = $ws; return $this; }

    public function getClassCode(): string { return $this->classCode; }
    public function setClassCode(string $code): self
    {
        $code = strtoupper(trim($code));
        if (!preg_match('/^[A-Z0-9]{1,20}$/', $code)) {
            throw new \DomainException('ETIM class code must be 1–20 uppercase alphanumerics (e.g. EC000043).');
        }
        $this->classCode = $code;
        return $this;
    }

    public function getClassType(): E_EtimClassType { return $this->classType; }
    public function setClassType(E_EtimClassType $t): self { $this->classType = $t; return $this; }

    public function getRelease(): string { return $this->release; }
    public function setRelease(string $r): self
    {
        $r = trim($r);
        if ($r === '' || strlen($r) > 20) {
            throw new \DomainException('ETIM release must be 1–20 characters (e.g. "9.0").');
        }
        $this->release = $r;
        return $this;
    }

    public function getClassVersion(): int { return $this->classVersion; }
    public function setClassVersion(int $v): self { $this->classVersion = max(1, $v); return $this; }

    public function getGroupCode(): string { return $this->groupCode; }
    public function setGroupCode(string $g): self
    {
        $g = strtoupper(trim($g));
        if (!preg_match('/^[A-Z0-9]{0,20}$/', $g)) {
            throw new \DomainException('ETIM group code must be 0–20 uppercase alphanumerics (e.g. EG000017).');
        }
        $this->groupCode = $g;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    /** @return Collection<int, M_EtimFeature> */
    public function getFeatures(): Collection { return $this->features; }

    public function addFeature(M_EtimFeature $f): self
    {
        if ($f->getEtimClass() !== $this) { $f->setEtimClass($this); }
        if (!$this->features->contains($f)) { $this->features->add($f); }
        return $this;
    }

    public function removeFeature(M_EtimFeature $f): self
    {
        $this->features->removeElement($f);
        return $this;
    }

    public function getFeatureByCode(string $code): ?M_EtimFeature
    {
        foreach ($this->features as $f) {
            if ($f->getFeatureCode() === strtoupper($code)) {
                return $f;
            }
        }
        return null;
    }

    /** @return Collection<int, M_EtimClassTranslation> */
    public function getClassTranslations(): Collection { return $this->classTranslations; }
    public function addClassTranslation(M_EtimClassTranslation $t): self
    {
        if ($t->getEtimClass() !== $this) { $t->setEtimClass($this); }
        if (!$this->classTranslations->contains($t)) { $this->classTranslations->add($t); }
        return $this;
    }

    /** @return Collection<int, M_EtimGroupTranslation> */
    public function getGroupTranslations(): Collection { return $this->groupTranslations; }
    public function addGroupTranslation(M_EtimGroupTranslation $t): self
    {
        if ($t->getEtimClass() !== $this) { $t->setEtimClass($this); }
        if (!$this->groupTranslations->contains($t)) { $this->groupTranslations->add($t); }
        return $this;
    }

    /** Class description in the given language. */
    public function getClassDescription(string $language = 'en'): string
    {
        foreach ($this->classTranslations as $t) {
            if ($t->getLanguage() === $language) { return $t->getDescription(); }
        }
        foreach ($this->classTranslations as $t) {
            if ($t->getLanguage() === 'en') { return $t->getDescription(); }
        }
        return $this->classCode;
    }

    /** Group description in the given language. */
    public function getGroupDescription(string $language = 'en'): string
    {
        foreach ($this->groupTranslations as $t) {
            if ($t->getLanguage() === $language) { return $t->getDescription(); }
        }
        foreach ($this->groupTranslations as $t) {
            if ($t->getLanguage() === 'en') { return $t->getDescription(); }
        }
        return $this->groupCode;
    }
}