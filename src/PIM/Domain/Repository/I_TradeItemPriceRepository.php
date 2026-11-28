<?php

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\Pricing\M_TradeItemPrice;

interface I_TradeItemPriceRepository
{
    public function findOneById(int $id): ?M_TradeItemPrice;

    /** @return M_TradeItemPrice[] */
    public function findAllForTradeItem(int $tradeItemId): array;

    public function findOneForTradeItemAndList(int $tradeItemId, int $priceListId): ?M_TradeItemPrice;

    public function save(M_TradeItemPrice $price): void;
    public function remove(M_TradeItemPrice $price): void;
}