<?php

namespace App\PIM\Application\CommandHandler\Pricing;

use App\PIM\Application\Command\Pricing\DeletePriceListCommand;
use App\PIM\Domain\Repository\I_PriceListRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class DeletePriceListHandler
{
    public function __construct(
        private I_PriceListRepository $priceLists,
        private AuditRecorder $audit
    ) {}

    public function __invoke(DeletePriceListCommand $command): void
    {
        $list = $this->priceLists->findOneById($command->priceListId)
            ?? throw new \DomainException('Price list not found.');
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_PRICE_LIST,
            entityId: (int) $list->getId(),
            action: E_AuditAction::PriceListDeleted,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->priceLists->remove($list);
    }
}