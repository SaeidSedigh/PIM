<?php

declare(strict_types=1);

namespace App\PIM\Application\Service\Channel\Adapter;

use App\PIM\Application\Service\Channel\ChannelSyncResult;
use App\PIM\Domain\Entity\Channel\M_Channel;

interface I_ChannelAdapter
{
    /**
     * Does this adapter handle the given channel?
     * Adapters are matched per channel code in the registry. Return true for
     * every channel your adapter can handle — the stub returns true for all.
     */
    public function supports(M_Channel $channel): bool;

    /**
     * Push a product payload to the channel.
     * Returns a result with success flag, externalId on success, error on failure.
     * Should throw only on truly fatal errors (network, auth) — business
     * validation failures should return a failed result.
     */
    public function sync(M_Channel $channel, array $payload): ChannelSyncResult;
}