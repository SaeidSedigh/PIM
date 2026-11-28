<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\TradeItem\M_TradeItem;

interface I_TradeItemRepository
{
    public function findOneById(int $id): ?M_TradeItem;
    public function findOneByCode(int $productId, string $internalCode): ?M_TradeItem;

    /** @return M_TradeItem[] */
    public function findAllForProduct(int $productId): array;

    /** How many trade items does this workstation have for this product? Used before product deletion. */
    public function countForProduct(int $productId): int;

    public function save(M_TradeItem $item): void;
    public function remove(M_TradeItem $item): void;
}