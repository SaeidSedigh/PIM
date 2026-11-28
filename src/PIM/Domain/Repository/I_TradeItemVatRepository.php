<?php 

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\Pricing\M_TradeItemVat;

interface I_TradeItemVatRepository
{
    /** @return M_TradeItemVat[] */
    public function findAllForTradeItem(int $tradeItemId): array;

    public function findOneForTradeItem(int $tradeItemId, string $countryCode): ?M_TradeItemVat;

    public function save(M_TradeItemVat $vat): void;
    public function remove(M_TradeItemVat $vat): void;
}