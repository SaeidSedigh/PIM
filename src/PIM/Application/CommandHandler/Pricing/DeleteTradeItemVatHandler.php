<?php

namespace App\PIM\Application\CommandHandler\Pricing;

use App\PIM\Application\Command\Pricing\DeleteTradeItemVatCommand;
use App\PIM\Domain\Repository\I_TradeItemVatRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class DeleteTradeItemVatHandler
{
    public function __construct(
        private I_TradeItemVatRepository $vats,
        private AuditRecorder $audit
    ) {}

    public function __invoke(DeleteTradeItemVatCommand $command): void
    {
        $vat = $this->vats->findOneForTradeItem($command->tradeItemId, $command->countryCode)
            ?? throw new \DomainException('VAT rate not found.');
            
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_TRADE_ITEM,
            entityId: $command->tradeItemId,
            action: E_AuditAction::TradeItemVatRemoved,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->vats->remove($vat);
    }
}