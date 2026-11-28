<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Workflow;

use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Entity\Product\M_ProductStatusHistory;
use App\PIM\Domain\Enum\E_ProductStatus;
use App\Domain\User\Entity\M_User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The workflow engine. It knows the transition map and the invariants,
 * but not who is allowed to do what — authorization lives in
 * ProductWorkflowVoter, called from the handlers.
 */
final readonly class ProductWorkflowService
{
    public function __construct(private EntityManagerInterface $em) {}

    /**
     * @return array{from: ?E_ProductStatus, to: E_ProductStatus, label: string}
     */
    public function apply(M_Product $product, string $transitionKey, M_User $actor, ?string $note = null): array
    {
        $definitions = ProductTransition::definitions();
        $def = $definitions[$transitionKey]
            ?? throw new \DomainException(sprintf('Unknown workflow transition "%s".', $transitionKey));

        if (!in_array($product->getStatus(), $def['from'], true)) {
            throw new \DomainException(sprintf(
                'Cannot %s a product currently in "%s". Allowed from: %s.',
                $def['label'],
                $product->getStatus()->label(),
                implode(', ', array_map(fn (E_ProductStatus $s) => $s->label(), $def['from'])),
            ));
        }

        if ($def['requires_note'] && ($note === null || trim($note) === '')) {
            throw new \DomainException(sprintf('A note is required when performing "%s".', $def['label']));
        }

        $from = $product->getStatus();
        $to   = $def['to'];

        // Per-transition side effects on the product itself
        match ($transitionKey) {
            ProductTransition::SUBMIT    => $product->markSubmitted(),
            ProductTransition::APPROVE   => $product->markApproved($actor),
            ProductTransition::REJECT    => $product->clearApproval(),
            default                      => null,
        };

        $product->setStatus($to);

        $history = new M_ProductStatusHistory();
        $history->setProduct($product);
        $history->setFromStatus($from);
        $history->setToStatus($to);
        $history->setChangedBy($actor);
        $history->setNote($note);

        $this->em->persist($history);
        $this->em->flush();

        return [
            'from'  => $from,
            'to'    => $to,
            'label' => $def['label'],
        ];
    }
}