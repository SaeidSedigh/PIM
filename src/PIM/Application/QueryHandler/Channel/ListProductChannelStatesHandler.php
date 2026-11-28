<?php

// ListProductChannelStatesHandler.php
namespace App\PIM\Application\QueryHandler\Channel;

use App\PIM\Application\DTO\Channel\ProductChannelStateView;
use App\PIM\Application\Query\Channel\ListProductChannelStatesQuery;
use App\PIM\Domain\Entity\Channel\M_ProductChannelState;
use App\PIM\Domain\Repository\I_ProductChannelStateRepository;

final readonly class ListProductChannelStatesHandler
{
    public function __construct(private I_ProductChannelStateRepository $states) {}

    /** @return ProductChannelStateView[] */
    public function __invoke(ListProductChannelStatesQuery $query): array
    {
        return array_map(
            fn (M_ProductChannelState $s) => new ProductChannelStateView(
                stateId: (int) $s->getId(),
                channelId: (int) $s->getChannel()->getId(),
                channelCode: $s->getChannel()->getCode(),
                channelName: $s->getChannel()->getName(),
                channelType: $s->getChannel()->getType()->value,
                syncStatus: $s->getSyncStatus()->value,
                syncStatusLabel: $s->getSyncStatus()->label(),
                syncStatusBadgeClass: $s->getSyncStatus()->badgeClass(),
                externalId: $s->getExternalId(),
                lastSyncedAt: $s->getLastSyncedAt()?->format(\DATE_ATOM),
                lastError: $s->getLastError(),
                retryCount: $s->getRetryCount(),
            ),
            $this->states->findAllForProduct($query->productId),
        );
    }
}