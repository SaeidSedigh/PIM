<?php

namespace App\PIM\Application\CommandHandler\TradeItem;

use App\PIM\Application\Command\TradeItem\SetTradeItemStatusCommand;
use App\PIM\Domain\Repository\I_TradeItemRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class SetTradeItemStatusHandler
{
    public function __construct(
        private I_TradeItemRepository $tradeItems,
        private AuditRecorder $audit
        ) {}

    public function __invoke(SetTradeItemStatusCommand $command): void
    {
        $item = $this->tradeItems->findOneById($command->tradeItemId)
            ?? throw new \DomainException('Trade item not found.');
        
        $item->setStatus($command->status);
        $this->tradeItems->save($item);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_TRADE_ITEM,
            entityId: $command->tradeItemId,
            action: E_AuditAction::TradeItemStatusChanged,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
    }
}