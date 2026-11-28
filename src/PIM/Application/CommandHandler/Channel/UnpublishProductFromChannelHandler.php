<?php

namespace App\PIM\Application\CommandHandler\Channel;

use App\PIM\Application\Command\Channel\UnpublishProductFromChannelCommand;
use App\PIM\Domain\Repository\I_ProductRepository;
use App\PIM\Application\Service\Channel\ChannelPublishService;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;


final readonly class UnpublishProductFromChannelHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private ChannelPublishService $channelPublish,
        private AuditRecorder $audit
    ) {}

    public function __invoke(UnpublishProductFromChannelCommand $command): void
    {
        $p = $this->products->findOneById($command->productId)
            ?? throw new \DomainException('Product not found.');
        $this->channelPublish->unpublishFromChannel($p, $command->channelId);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_PRODUCT,
            entityId: (int) $p->getId(),
            action: E_AuditAction::ChannelUnpublished,
            changedFields : ["ChannelId"=>$command->channelId],
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
    }
}