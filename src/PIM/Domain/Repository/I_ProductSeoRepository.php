<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\Product\M_ProductSeo;

interface I_ProductSeoRepository
{
    public function isSlugTaken(
        int $workstationId,
        string $language,
        string $slug,
        ?int $exceptProductId = null,
    ): bool;

    public function save(M_ProductSeo $seo): void;
    public function remove(M_ProductSeo $seo): void;
}