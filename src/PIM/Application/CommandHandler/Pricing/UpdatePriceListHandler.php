<?php

namespace App\PIM\Application\CommandHandler\Pricing;

use App\PIM\Application\Command\Pricing\UpdatePriceListCommand;
use App\PIM\Domain\Repository\I_PriceListRepository;
use App\PIM\Domain\Repository\I_ChannelRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class UpdatePriceListHandler
{
    public function __construct(
        private I_PriceListRepository $priceLists,
        private I_ChannelRepository $channels,
        private AuditRecorder $audit
    ) {}

    public function __invoke(UpdatePriceListCommand $command): void
    {
        $list = $this->priceLists->findOneById($command->priceListId)
            ?? throw new \DomainException('Price list not found.');

        $list->setName($command->name);
        $list->setCountryCode($command->countryCode);

        $channel = $command->channelId !== null
            ? $this->channels->findOneById($command->channelId)
                ?? throw new \DomainException('Channel not found.')
            : null;
        $list->setChannel($channel);

        $list->setIsActive($command->isActive);
        $this->priceLists->save($list);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_PRICE_LIST,
            entityId: $command->priceListId,
            action: E_AuditAction::PriceListUpdated,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );

        if ($command->isDefault && !$list->isDefault()) {
            $this->priceLists->makeDefault($list);
        }
    }
}