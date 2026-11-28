<?php

declare(strict_types=1);

namespace App\DAM\Domain\Repository;

use App\DAM\Domain\Entity\Asset\M_Asset;

interface I_AssetRepository
{
    public function findOneById(int $id): ?M_Asset;

    /** @return M_Asset[] every asset belonging to a product, ordered */
    public function findAllForProduct(int $productId): array;

    /** @return M_Asset[] IMAGE-type assets for a product, ordered */
    public function findImagesForProduct(int $productId): array;

    public function save(M_Asset $asset): void;
    public function remove(M_Asset $asset): void;
}