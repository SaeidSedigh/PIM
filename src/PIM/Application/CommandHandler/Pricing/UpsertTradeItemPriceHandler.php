<?php

namespace App\PIM\Application\CommandHandler\Pricing;

use App\PIM\Application\Command\Pricing\UpsertTradeItemPriceCommand;
use App\PIM\Domain\Entity\Pricing\M_TradeItemPrice;
use App\PIM\Domain\Repository\I_PriceListRepository;
use App\PIM\Domain\Repository\I_TradeItemPriceRepository;
use App\PIM\Domain\Repository\I_TradeItemRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class UpsertTradeItemPriceHandler
{
    public function __construct(
        private I_TradeItemRepository $tradeItems,
        private I_PriceListRepository $priceLists,
        private I_TradeItemPriceRepository $prices,
        private AuditRecorder $audit
    ) {}

    public function __invoke(UpsertTradeItemPriceCommand $command): int
    {
        $item = $this->tradeItems->findOneById($command->tradeItemId)
            ?? throw new \DomainException('Trade item not found.');
        $list = $this->priceLists->findOneById($command->priceListId)
            ?? throw new \DomainException('Price list not found.');

        $price = $this->prices->findOneForTradeItemAndList($command->tradeItemId, $command->priceListId)
            ?? new M_TradeItemPrice();
        if ($price->getId() === null) {
            $price->setTradeItem($item);
            $price->setPriceList($list);
            $item->addPrice($price);
        }

        $price->setNetPrice($command->netPrice);
        $price->setGrossPrice($command->grossPrice);
        $price->setSuggestedPrice($command->suggestedPrice);
        $price->setExternalPriceId($command->externalPriceId);
        $price->setStartDate($command->startDate);
        $price->setEndDate($command->endDate);
        $price->setPriceOnRequest($command->priceOnRequest);

        if (!$price->hasValue()) {
            throw new \DomainException('Price must have a net or gross amount, or be marked as "on request".');
        }

        $this->prices->save($price);
        
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_TRADE_ITEM,
            entityId: $command->tradeItemId,
            action: E_AuditAction::TradeItemPriceUpsert,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        
        return (int) $price->getId();
    }
}