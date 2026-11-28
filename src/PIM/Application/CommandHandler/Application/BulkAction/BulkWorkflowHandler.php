<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\Application\BulkAction;

use App\PIM\Application\Command\Application\BulkAction\ApproveProductCommand;
use App\PIM\Application\Command\Application\BulkAction\BulkWorkflowCommand;
use App\PIM\Application\Command\Application\BulkAction\PublishProductCommand;
use App\PIM\Application\Command\Application\BulkAction\RejectProductCommand;
use App\PIM\Application\Command\Application\BulkAction\SubmitProductForReviewCommand;
use App\PIM\Application\DTO\Application\BulkAction\BulkActionResult;
use App\PIM\Application\DTO\Application\BulkAction\BulkProductResult;
use App\PIM\Domain\Repository\I_ProductRepository;

final readonly class BulkWorkflowHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private SubmitProductForReviewHandler $submit,
        private ApproveProductHandler $approve,
        private RejectProductHandler $reject,
        private PublishProductHandler $publish,
    ) {}

    public function __invoke(BulkWorkflowCommand $command): BulkActionResult
    {
        $results = [];

        foreach ($command->productIds as $productId) {
            // Fetch for code display — even on failure we want to name the product
            $product = $this->products->findOneById($productId);
            $code = $product?->getInternalProductCode() ?? '#' . $productId;

            try {
                if ($product === null) {
                    throw new \DomainException('Product not found (may have been filtered out or deleted).');
                }

                match ($command->transitionKey) {
                    'submit'  => ($this->submit)(new SubmitProductForReviewCommand($productId, $command->actorUserId, $command->note)),
                    'approve' => ($this->approve)(new ApproveProductCommand($productId, $command->actorUserId)),
                    'reject'  => ($this->reject)(new RejectProductCommand($productId, $command->actorUserId, $command->note ?? '')),
                    'publish' => ($this->publish)(new PublishProductCommand($productId, $command->actorUserId)),
                    default   => throw new \DomainException(sprintf('Unknown transition "%s".', $command->transitionKey)),
                };

                $results[] = new BulkProductResult($productId, $code, true, null);
            } catch (\Throwable $e) {
                $results[] = new BulkProductResult($productId, $code, false, $e->getMessage());
            }
        }

        return new BulkActionResult($results);
    }
}