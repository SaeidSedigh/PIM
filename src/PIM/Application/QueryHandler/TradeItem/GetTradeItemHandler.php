<?php
namespace App\PIM\Application\QueryHandler\TradeItem;

use App\PIM\Application\DTO\TradeItem\TradeItemDetailView;
use App\PIM\Application\Query\TradeItem\GetTradeItemQuery;
use App\PIM\Domain\Entity\Product\Language\LanguageList;
use App\PIM\Domain\Repository\I_TradeItemRepository;

final readonly class GetTradeItemHandler
{
    public function __construct(private I_TradeItemRepository $tradeItems) {}

    public function __invoke(GetTradeItemQuery $query): TradeItemDetailView
    {
        $t = $this->tradeItems->findOneById($query->tradeItemId)
            ?? throw new \DomainException('Trade item not found.');

        $translations = [];
        foreach ($t->getTranslations() as $tr) {
            $translations[$tr->getLanguage()] = [
                'language' => $tr->getLanguage(),
                'title' => $tr->getTitle(),
                'shortDescription' => $tr->getShortDescription(),
                'longDescription' => $tr->getLongDescription(),
                'marketingText' => $tr->getMarketingText(),
                'webText' => $tr->getWebText(),
            ];
        }

        return new TradeItemDetailView(
            id: (int) $t->getId(),
            productId: (int) $t->getProduct()->getId(),
            productCode: $t->getProduct()->getInternalProductCode(),
            code: $t->getInternalCode(),
            externalId: $t->getExternalId(),
            gtin: $t->getGtin(),
            supplierCode: $t->getSupplierCode(),
            status: $t->getStatus()->value,
            statusLabel: $t->getStatus()->label(),
            statusBadgeClass: $t->getStatus()->badgeClass(),
            isOrderable: $t->isOrderable(),
            isCurrentlyOrderable: $t->isCurrentlyOrderable(),
            makeToStock: $t->isMakeToStock(),
            isCuttable: $t->isCuttable(),
            weight: $t->getWeight(),
            weightUom: $t->getWeightUom(),
            width: $t->getWidth(),
            height: $t->getHeight(),
            depth: $t->getDepth(),
            dimensionUom: $t->getDimensionUom(),
            volume: $t->getVolume(),
            volumeUom: $t->getVolumeUom(),
            minimumOrderQuantity: $t->getMinimumOrderQuantity(),
            orderMultiple: $t->getOrderMultiple(),
            orderUom: $t->getOrderUom(),
            deliveryTimeMin: $t->getDeliveryTimeMin(),
            deliveryTimeMax: $t->getDeliveryTimeMax(),
            deliveryTimeUom: $t->getDeliveryTimeUom()?->value,
            packageTypeCode: $t->getPackageTypeCode(),
            packages: $t->getPackages(),
            packagingStackable: $t->getPackagingStackable(),
            packageFragile: $t->isPackageFragile(),
            packageBestBefore: $t->isPackageBestBefore(),
            startDate: $t->getStartDate()?->format('Y-m-d'),
            createdAt: $t->getCreatedAt()->format(\DATE_ATOM),
            updatedAt: $t->getUpdatedAt()->format(\DATE_ATOM),
            translations: $translations,
            availableLanguages: LanguageList::availableFor($t->getTranslatedLanguages()),
        );
    }
}