<?php

namespace App\PIM\Application\QueryHandler\Pricing;

use App\PIM\Application\DTO\Pricing\TradeItemVatView;
use App\PIM\Application\Query\Pricing\ListTradeItemVatsQuery;
use App\PIM\Domain\Entity\Pricing\M_TradeItemVat;
use App\PIM\Domain\Repository\I_TradeItemVatRepository;

final readonly class ListTradeItemVatsHandler
{
    public function __construct(private I_TradeItemVatRepository $vats) {}

    /** @return TradeItemVatView[] */
    public function __invoke(ListTradeItemVatsQuery $query): array
    {
        return array_map(
            fn (M_TradeItemVat $v) => new TradeItemVatView(
                countryCode: $v->getCountryCode(),
                vatCode: $v->getVatCode(),
                vatRate: $v->getVatRate(),
                vatType: $v->getVatType()->value,
                vatTypeLabel: $v->getVatType()->label(),
                vatTypeBadgeClass: $v->getVatType()->badgeClass(),
            ),
            $this->vats->findAllForTradeItem($query->tradeItemId),
        );
    }
}