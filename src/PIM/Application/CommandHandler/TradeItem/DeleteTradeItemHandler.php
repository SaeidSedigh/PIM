<?php

namespace App\PIM\Application\CommandHandler\TradeItem;

use App\PIM\Application\Command\TradeItem\DeleteTradeItemCommand;
use App\PIM\Domain\Repository\I_TradeItemRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class DeleteTradeItemHandler
{
    public function __construct(
        private I_TradeItemRepository $tradeItems,
        private AuditRecorder $audit
        ) {}

    public function __invoke(DeleteTradeItemCommand $command): void
    {
        $item = $this->tradeItems->findOneById($command->tradeItemId)
            ?? throw new \DomainException('Trade item not found.');

        $productId = $item->getProduct()->getId();
        if ($item->getProduct() !== null) {
            $item->getProduct()->removeTradeItem($item);
        }
        $this->tradeItems->remove($item);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_TRADE_ITEM,
            entityId: $command->tradeItemId,
            action: E_AuditAction::TradeItemDeleted,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
    }
}