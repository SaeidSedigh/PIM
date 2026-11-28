<?php

namespace App\PIM\Application\CommandHandler\Pricing;

use App\PIM\Application\Command\Pricing\UpsertTradeItemVatCommand;
use App\PIM\Domain\Entity\Pricing\M_TradeItemVat;
use App\PIM\Domain\Repository\I_TradeItemVatRepository;
use App\PIM\Domain\Repository\I_TradeItemRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class UpsertTradeItemVatHandler
{
    public function __construct(
        private I_TradeItemRepository $tradeItems,
        private I_TradeItemVatRepository $vats,
        private AuditRecorder $audit
    ) {}

    public function __invoke(UpsertTradeItemVatCommand $command): void
    {
        $item = $this->tradeItems->findOneById($command->tradeItemId)
            ?? throw new \DomainException('Trade item not found.');

        $vat = $this->vats->findOneForTradeItem($command->tradeItemId, $command->countryCode)
            ?? new M_TradeItemVat();
        if ($vat->getTradeItem() === null) {
            $vat->setTradeItem($item);
        }

        $vat->setCountryCode($command->countryCode);
        $vat->setVatCode($command->vatCode);
        $vat->setVatRate($command->vatRate);
        $vat->setVatType($command->vatType);
        $item->addVatRate($vat);
        $this->vats->save($vat);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_TRADE_ITEM,
            entityId: (int) $command->tradeItemId,
            action: E_AuditAction::TradeItemVatUpserted,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
    }
}