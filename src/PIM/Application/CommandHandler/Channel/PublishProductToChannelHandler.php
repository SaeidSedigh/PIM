<?php

namespace App\PIM\Application\CommandHandler\Channel;

use App\PIM\Application\Command\Channel\PublishProductToChannelCommand;
use App\PIM\Domain\Enum\Product\E_ProductStatus;
use App\PIM\Domain\Repository\I_ProductRepository;
use App\PIM\Application\Service\Channel\ChannelPublishService;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class PublishProductToChannelHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private ChannelPublishService $channelPublish,
        private AuditRecorder $audit
    ) {}

    public function __invoke(PublishProductToChannelCommand $command): void
    {
        $p = $this->products->findOneById($command->productId)
            ?? throw new \DomainException('Product not found.');

        if ($p->getStatus() !== E_ProductStatus::Published) {
            throw new \DomainException(sprintf(
                'Product must be PUBLISHED first (current: %s). Drive it through the workflow before publishing to a channel.',
                $p->getStatus()->value,
            ));
        }
        
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_PRODUCT,
            entityId: (int) $p->getId(),
            action: E_AuditAction::ChannelPublished,
            changedFields : ["ChannelId"=>$command->channelId],
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->channelPublish->publishToChannel($p, $command->channelId);
    }
}