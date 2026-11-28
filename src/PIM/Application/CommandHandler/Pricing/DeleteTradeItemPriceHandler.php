<?php

namespace App\PIM\Application\CommandHandler\Pricing;

use App\PIM\Application\Command\Pricing\DeleteTradeItemPriceCommand;
use App\PIM\Domain\Repository\I_TradeItemPriceRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;


final readonly class DeleteTradeItemPriceHandler
{
    public function __construct(
        private I_TradeItemPriceRepository $prices,
        private AuditRecorder $audit
    ) {}

    public function __invoke(DeleteTradeItemPriceCommand $command): void
    {
        $price = $this->prices->findOneById($command->priceId)
            ?? throw new \DomainException('Price not found.');
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_PRICE_LIST,
            entityId: $command->priceId,
            action: E_AuditAction::TradeItemPriceRemoved,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->prices->remove($price);
    }
}