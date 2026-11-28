<?php

namespace App\PIM\Application\CommandHandler\TradeItem;

use App\PIM\Application\Command\TradeItem\UpdateTradeItemCommand;
use App\PIM\Domain\Repository\I_TradeItemRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class UpdateTradeItemHandler
{
    public function __construct(
        private I_TradeItemRepository $tradeItems,
        private AuditRecorder $audit
        ) {}

    public function __invoke(UpdateTradeItemCommand $command): void
    {
        $item = $this->tradeItems->findOneById($command->tradeItemId)
            ?? throw new \DomainException('Trade item not found.');

        $item->setExternalId($command->externalId);
        $item->setGtin($command->gtin);
        $item->setSupplierCode($command->supplierCode);
        $item->setWeight($command->weight, $command->weightUom);
        $item->setDimensions($command->width, $command->height, $command->depth, $command->dimensionUom);
        $item->setVolume($command->volume, $command->volumeUom);
        $item->setMinimumOrderQuantity($command->minimumOrderQuantity);
        $item->setOrderMultiple($command->orderMultiple);
        $item->setOrderUom($command->orderUom);
        $item->setDeliveryTime($command->deliveryTimeMin, $command->deliveryTimeMax, $command->deliveryTimeUom);
        $item->setIsOrderable($command->isOrderable);
        $item->setMakeToStock($command->makeToStock);
        $item->setIsCuttable($command->isCuttable);
        $item->setPackageTypeCode($command->packageTypeCode);
        $item->setPackages($command->packages);
        $item->setPackagingStackable($command->packagingStackable);
        $item->setPackageFragile($command->packageFragile);
        $item->setPackageBestBefore($command->packageBestBefore);
        $item->setStartDate($command->startDate);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_TRADE_ITEM,
            entityId: $command->tradeItemId,
            action: E_AuditAction::TradeItemUpdated,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->tradeItems->save($item);
    }
}