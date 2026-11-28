<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\TradeItem;

use App\PIM\Application\Command\TradeItem\CreateTradeItemCommand;
use App\PIM\Domain\Entity\TradeItem\M_TradeItem;
use App\PIM\Domain\Entity\TradeItem\M_TradeItemTranslation;
use App\PIM\Domain\Repository\I_ProductRepository;
use App\PIM\Domain\Repository\I_TradeItemRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class CreateTradeItemHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private I_TradeItemRepository $tradeItems,
        private AuditRecorder $audit
    ) {}

    public function __invoke(CreateTradeItemCommand $command): int
    {
        $product = $this->products->findOneById($command->productId)
            ?? throw new \DomainException('Product not found.');

        if ($this->tradeItems->findOneByCode($command->productId, $command->internalCode) !== null) {
            throw new \DomainException(sprintf(
                'A trade item with code "%s" already exists for this product.',
                $command->internalCode,
            ));
        }

        $item = new M_TradeItem();
        $item->setProduct($product);
        $item->setInternalCode($command->internalCode);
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

        if ($command->title !== null && trim($command->title) !== '') {
            $translation = new M_TradeItemTranslation();
            $translation->setLanguage('en');
            $translation->setTitle($command->title);
            $translation->setShortDescription($command->shortDescription);
            $translation->setLongDescription($command->longDescription);
            $item->addTranslation($translation);
        }

        $product->addTradeItem($item);
        $this->tradeItems->save($item);
        
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_TRADE_ITEM,
            entityId: (int) $item->getId(),
            action: E_AuditAction::TradeItemCreated,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );

        return (int) $item->getId();
    }
}