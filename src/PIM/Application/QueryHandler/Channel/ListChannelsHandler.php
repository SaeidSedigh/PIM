<?php

namespace App\PIM\Application\QueryHandler\Channel;

use App\PIM\Application\DTO\Channel\ChannelView;
use App\PIM\Application\Query\Channel\ListChannelsQuery;
use App\PIM\Domain\Entity\Channel\M_Channel;
use App\PIM\Domain\Enum\Channel\E_ChannelSyncStatus;
use App\PIM\Domain\Repository\I_ChannelRepository;
use App\PIM\Domain\Repository\I_ProductChannelStateRepository;

final readonly class ListChannelsHandler
{
    public function __construct(
        private I_ChannelRepository $channels,
        private I_ProductChannelStateRepository $states,
    ) {}

    /** @return ChannelView[] */
    public function __invoke(ListChannelsQuery $query): array
    {
        return array_map(
            fn (M_Channel $c) => $this->toView($c),
            $this->channels->findAllOrdered($query->onlyActive),
        );
    }

    private function toView(M_Channel $c): ChannelView
    {
        $states = $this->states->findAllForChannel((int) $c->getId());
        $synced = $pending = $failed = 0;
        foreach ($states as $s) {
            match ($s->getSyncStatus()) {
                E_ChannelSyncStatus::Synced  => $synced++,
                E_ChannelSyncStatus::Pending => $pending++,
                E_ChannelSyncStatus::Failed, E_ChannelSyncStatus::Drifted => $failed++,
            };
        }

        return new ChannelView(
            id: (int) $c->getId(),
            code: $c->getCode(),
            name: $c->getName(),
            type: $c->getType()->value,
            typeLabel: $c->getType()->label(),
            typeBadgeClass: $c->getType()->badgeClass(),
            baseUrl: $c->getBaseUrl(),
            sortOrder: $c->getSortOrder(),
            isActive: $c->isActive(),
            productCount: count($states),
            syncedCount: $synced,
            pendingCount: $pending,
            failedCount: $failed,
            createdAt: $c->getCreatedAt()->format(\DATE_ATOM),
        );
    }
}