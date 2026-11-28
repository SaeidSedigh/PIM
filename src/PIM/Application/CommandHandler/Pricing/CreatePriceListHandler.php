<?php
namespace App\PIM\Application\CommandHandler\Pricing;

use App\PIM\Application\Command\Pricing\CreatePriceListCommand;
use App\PIM\Domain\Entity\Pricing\M_PriceList;
use App\PIM\Domain\Repository\I_PriceListRepository;
use App\PIM\Domain\Repository\I_ChannelRepository;
use App\Domain\Workstation\Repository\I_WorkstationRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class CreatePriceListHandler
{
    public function __construct(
        private I_PriceListRepository $priceLists,
        private I_WorkstationRepository $workstations,
        private I_ChannelRepository $channels,
        private AuditRecorder $audit
    ) {}

    public function __invoke(CreatePriceListCommand $command): int
    {
        $ws = $this->workstations->findOneById($command->workstationId)
            ?? throw new \DomainException('Workstation not found.');

        if ($this->priceLists->findOneByCode($command->workstationId, $command->code) !== null) {
            throw new \DomainException(sprintf('A price list with code "%s" already exists.', $command->code));
        }

        $list = new M_PriceList();
        $list->assignOwningWorkstation($ws);
        $list->setCode($command->code);
        $list->setName($command->name);
        $list->setCurrency($command->currency);
        $list->setCountryCode($command->countryCode);

        if ($command->channelId !== null) {
            $channel = $this->channels->findOneById($command->channelId)
                ?? throw new \DomainException('Channel not found.');
            $list->setChannel($channel);
        }

        $this->priceLists->save($list);

        if ($command->isDefault) {
            $this->priceLists->makeDefault($list);
        }
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_PRICE_LIST,
            entityId: (int) $list->getId(),
            action: E_AuditAction::PriceListCreated,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        return (int) $list->getId();
    }
}