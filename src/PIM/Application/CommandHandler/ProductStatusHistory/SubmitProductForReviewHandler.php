<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\ProductStatusHistory;

use App\PIM\Application\Command\ProductStatusHistory\SubmitProductForReviewCommand;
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

final readonly class SubmitProductForReviewHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private I_UserRepository $users,
        private ProductWorkflowService $workflow,
        private Security $security,
        private AuditRecorder $audit
    ) {}

    public function __invoke(SubmitProductForReviewCommand $command): void
    {
        $product = $this->products->findOneById($command->productId)
            ?? throw new \DomainException('Product not found.');

        if (!$this->security->isGranted(ProductWorkflowVoter::SUBMIT, $product)) {
            throw new AccessDeniedException('You cannot submit this product for review.');
        }

        $actor = $this->users->findOneById($command->actorUserId)
            ?? throw new \DomainException('Acting user not found.');

        $this->workflow->apply($product, ProductTransition::SUBMIT, $actor, $command->note);
        
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_PRODUCT,
            entityId: $command->productId,
            action: E_AuditAction::ProductStateSubmitted,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
    }
}