<?php

namespace App\PIM\Application\QueryHandler\TradeItem;

use App\PIM\Application\DTO\TradeItem\TradeItemView;
use App\PIM\Application\Query\TradeItem\ListTradeItemsForProductQuery;
use App\PIM\Domain\Entity\TradeItem\M_TradeItem;
use App\PIM\Domain\Repository\I_TradeItemRepository;

final readonly class ListTradeItemsForProductHandler
{
    public function __construct(private I_TradeItemRepository $tradeItems) {}

    /** @return TradeItemView[] */
    public function __invoke(ListTradeItemsForProductQuery $query): array
    {
        return array_map(
            fn (M_TradeItem $t) => $this->toView($t),
            $this->tradeItems->findAllForProduct($query->productId),
        );
    }

    private function toView(M_TradeItem $t): TradeItemView
    {
        $delivery = '—';
        if ($t->getDeliveryTimeMin() !== null || $t->getDeliveryTimeMax() !== null) {
            $uom = $t->getDeliveryTimeUom()?->label() ?? '';
            $min = $t->getDeliveryTimeMin();
            $max = $t->getDeliveryTimeMax();
            $delivery = ($min !== null ? $min : '?') . '–' . ($max !== null ? $max : '?') . ' ' . $uom;
        }

        return new TradeItemView(
            id: (int) $t->getId(),
            productId: (int) $t->getProduct()->getId(),
            code: $t->getInternalCode(),
            title: $t->getDisplayTitle(),
            gtin: $t->getGtin(),
            status: $t->getStatus()->value,
            statusLabel: $t->getStatus()->label(),
            statusBadgeClass: $t->getStatus()->badgeClass(),
            isOrderable: $t->isOrderable(),
            isCurrentlyOrderable: $t->isCurrentlyOrderable(),
            weight: $t->getWeight(),
            weightUom: $t->getWeightUom(),
            deliveryTimeDisplay: $delivery,
            updatedAt: $t->getUpdatedAt()->format(\DATE_ATOM),
        );
    }
}