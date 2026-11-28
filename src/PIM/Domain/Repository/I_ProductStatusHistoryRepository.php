<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Entity\Product\M_ProductStatusHistory;

interface I_ProductStatusHistoryRepository
{
    /** @return M_ProductStatusHistory[] newest first */
    public function findForProduct(M_Product $product): array;

    public function save(M_ProductStatusHistory $history): void;
}