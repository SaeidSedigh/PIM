<?php

declare(strict_types=1);

namespace App\PIM\Application\Service\Channel;
use App\PIM\Application\Service\Channel\Adapter\I_ChannelAdapter;
use App\PIM\Domain\Entity\Channel\M_Channel;

final class ChannelAdapterRegistry
{
    /** @var I_ChannelAdapter[] */
    private array $adapters = [];

    /** Called by the compiler pass. Do not call directly. */
    public function addAdapter(I_ChannelAdapter $adapter): void
    {
        $this->adapters[] = $adapter;
    }

    public function getFor(M_Channel $channel): I_ChannelAdapter
    {
        foreach ($this->adapters as $adapter) {
            if ($adapter->supports($channel)) {
                return $adapter;
            }
        }
        throw new \RuntimeException(sprintf(
            'No channel adapter registered for channel "%s" (type %s).',
            $channel->getCode(),
            $channel->getType()->value,
        ));
    }
}