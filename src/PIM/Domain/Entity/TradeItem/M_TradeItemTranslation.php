<?php

declare(strict_types=1);

namespace App\PIM\Domain\Entity\TradeItem;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'trade_item_translations')]
#[ORM\UniqueConstraint(name: 'uniq_trade_item_trans_lang', columns: ['trade_item_id', 'language'])]
class M_TradeItemTranslation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'translation_id', type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: M_TradeItem::class, inversedBy: 'translations')]
    #[ORM\JoinColumn(name: 'trade_item_id', referencedColumnName: 'trade_item_id', nullable: false, onDelete: 'CASCADE')]
    private ?M_TradeItem $tradeItem = null;

    #[ORM\Column(name: 'language', type: Types::STRING, length: 10)]
    private string $language = 'en';

    #[ORM\Column(name: 'title', type: Types::STRING, length: 255)]
    private string $title = '';

    #[ORM\Column(name: 'short_description', type: Types::STRING, length: 500, nullable: true)]
    private ?string $shortDescription = null;

    #[ORM\Column(name: 'long_description', type: Types::TEXT, nullable: true)]
    private ?string $longDescription = null;

    #[ORM\Column(name: 'marketing_text', type: Types::TEXT, nullable: true)]
    private ?string $marketingText = null;

    #[ORM\Column(name: 'web_text', type: Types::TEXT, nullable: true)]
    private ?string $webText = null;

    public function getId(): ?int { return $this->id; }

    public function getTradeItem(): ?M_TradeItem { return $this->tradeItem; }
    public function setTradeItem(M_TradeItem $t): self { $this->tradeItem = $t; return $this; }

    public function getLanguage(): string { return $this->language; }
    public function setLanguage(string $lang): self
    {
        if (!preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $lang)) {
            throw new \DomainException('Language must be ISO 639-1.');
        }
        $this->language = $lang;
        return $this;
    }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $t): self
    {
        $t = trim($t);
        if ($t === '' || mb_strlen($t) > 255) {
            throw new \DomainException('Title must be 1–255 characters.');
        }
        $this->title = $t;
        return $this;
    }

    public function getShortDescription(): ?string { return $this->shortDescription; }
    public function setShortDescription(?string $v): self
    {
        if ($v !== null && mb_strlen($v) > 500) {
            throw new \DomainException('Short description must be at most 500 characters.');
        }
        $this->shortDescription = $v ?: null;
        return $this;
    }

    public function getLongDescription(): ?string { return $this->longDescription; }
    public function setLongDescription(?string $v): self { $this->longDescription = $v ?: null; return $this; }

    public function getMarketingText(): ?string { return $this->marketingText; }
    public function setMarketingText(?string $v): self { $this->marketingText = $v ?: null; return $this; }

    public function getWebText(): ?string { return $this->webText; }
    public function setWebText(?string $v): self { $this->webText = $v ?: null; return $this; }
}