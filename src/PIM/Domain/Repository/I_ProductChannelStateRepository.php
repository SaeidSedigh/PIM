<?php

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\Channel\M_ProductChannelState;

interface I_ProductChannelStateRepository
{
    public function findOneById(int $id): ?M_ProductChannelState;
    public function findOneByProductAndChannel(int $productId, int $channelId): ?M_ProductChannelState;

    /** @return M_ProductChannelState[] */
    public function findAllForProduct(int $productId): array;

    /** @return M_ProductChannelState[] */
    public function findAllForChannel(int $channelId): array;

    public function save(M_ProductChannelState $state): void;
    public function remove(M_ProductChannelState $state): void;
}