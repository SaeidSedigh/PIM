<?php

namespace App\PIM\Application\CommandHandler\ProductStatusHistory;

use App\PIM\Application\Command\ProductStatusHistory\PublishProductCommand;
use App\PIM\Domain\Repository\I_ProductRepository;
use App\PIM\Infrastructure\Security\Voter\ProductWorkflowVoter;
use App\PIM\Infrastructure\Workflow\ProductTransition;
use App\PIM\Infrastructure\Workflow\ProductWorkflowService;
use App\PIM\Application\Service\Channel\ChannelPublishService;

use App\PIM\Infrastructure\Workflow\ProductPublishPreconditionChecker;
use App\Domain\User\Repository\I_UserRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class PublishProductHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private I_UserRepository $users,
        private ProductWorkflowService $workflow,
        private ProductPublishPreconditionChecker $preconditions,   // ← new
        private ChannelPublishService $channelPublish,
        private Security $security,
        private AuditRecorder $audit
    ) {}

    public function __invoke(PublishProductCommand $command): void
    {
        $product = $this->products->findOneById($command->productId)
            ?? throw new \DomainException('Product not found.');

        if (!$this->security->isGranted(ProductWorkflowVoter::PUBLISH, $product)) {
            throw new AccessDeniedException('You cannot publish this product.');
        }

        // Epic 3/4 will add SEO + primary-image preconditions here.
        $this->preconditions->check($product);   // ← new line

        $actor = $this->users->findOneById($command->actorUserId)
            ?? throw new \DomainException('Acting user not found.');
       
        $this->workflow->apply($product, ProductTransition::PUBLISH, $actor);
        $this->channelPublish->publishToAllActiveChannels($product);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_PRODUCT,
            entityId: $command->productId,
            action: E_AuditAction::ProductStatePublished,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
    }
}