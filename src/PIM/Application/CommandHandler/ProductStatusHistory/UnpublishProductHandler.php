<?php

namespace App\PIM\Application\CommandHandler\ProductStatusHistory;

use App\PIM\Application\Command\ProductStatusHistory\UnpublishProductCommand;
use App\PIM\Domain\Repository\I_ProductRepository;
use App\PIM\Infrastructure\Security\Voter\ProductWorkflowVoter;
use App\PIM\Infrastructure\Workflow\ProductTransition;
use App\PIM\Infrastructure\Workflow\ProductWorkflowService;
use App\Domain\User\Repository\I_UserRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class UnpublishProductHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private I_UserRepository $users,
        private ProductWorkflowService $workflow,
        private Security $security,
        private AuditRecorder $audit
    ) {}

    public function __invoke(UnpublishProductCommand $command): void
    {
        $product = $this->products->findOneById($command->productId)
            ?? throw new \DomainException('Product not found.');

        $attribute = $command->republish
            ? ProductWorkflowVoter::PUBLISH
            : ProductWorkflowVoter::UNPUBLISH;

        if (!$this->security->isGranted($attribute, $product)) {
            throw new AccessDeniedException('You cannot change this product\'s publication state.');
        }

        $actor = $this->users->findOneById($command->actorUserId)
            ?? throw new \DomainException('Acting user not found.');

        $transition = $command->republish ? ProductTransition::REPUBLISH : ProductTransition::UNPUBLISH;
        $this->workflow->apply($product, $transition, $actor);
        
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_PRODUCT,
            entityId: $command->productId,
            action: E_AuditAction::ProductStateUnpublished,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
    }
}