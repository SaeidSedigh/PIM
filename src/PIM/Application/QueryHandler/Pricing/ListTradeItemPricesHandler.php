<?php

namespace App\PIM\Application\QueryHandler\Pricing;

use App\PIM\Application\DTO\Pricing\TradeItemPriceView;
use App\PIM\Application\Query\Pricing\ListTradeItemPricesQuery;
use App\PIM\Domain\Entity\Pricing\M_TradeItemPrice;
use App\PIM\Domain\Repository\I_TradeItemPriceRepository;

final readonly class ListTradeItemPricesHandler
{
    public function __construct(private I_TradeItemPriceRepository $prices) {}

    /** @return TradeItemPriceView[] */
    public function __invoke(ListTradeItemPricesQuery $query): array
    {
        return array_map(
            fn (M_TradeItemPrice $p) => new TradeItemPriceView(
                id: (int) $p->getId(),
                priceListId: (int) $p->getPriceList()->getId(),
                priceListCode: $p->getPriceList()->getCode(),
                priceListName: $p->getPriceList()->getName(),
                currency: $p->getPriceList()->getCurrency(),
                priceListIsDefault: $p->getPriceList()->isDefault(),
                netPrice: $p->getNetPrice(),
                grossPrice: $p->getGrossPrice(),
                suggestedPrice: $p->getSuggestedPrice(),
                priceOnRequest: $p->isPriceOnRequest(),
                startDate: $p->getStartDate()?->format('Y-m-d'),
                endDate: $p->getEndDate()?->format('Y-m-d'),
                isCurrentlyActive: $p->isCurrentlyActive(),
                updatedAt: $p->getUpdatedAt()->format(\DATE_ATOM),
            ),
            $this->prices->findAllForTradeItem($query->tradeItemId),
        );
    }
}