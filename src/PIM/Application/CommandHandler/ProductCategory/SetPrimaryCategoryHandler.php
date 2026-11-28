<?php

namespace App\PIM\Application\CommandHandler\ProductCategory;

use App\PIM\Application\Command\ProductCategory\SetPrimaryCategoryCommand;
use App\PIM\Domain\Repository\I_CategoryRepository;
use App\PIM\Domain\Repository\I_ProductRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class SetPrimaryCategoryHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private I_CategoryRepository $categories,
        private AuditRecorder $audit
    ) {}

    public function __invoke(SetPrimaryCategoryCommand $command): void
    {
        $product = $this->products->findOneById($command->productId)
            ?? throw new \DomainException('Product not found.');

        $category = $this->categories->findOneById($command->categoryId)
            ?? throw new \DomainException('Category not found.');

        $product->setPrimaryCategory($category);
        $this->products->save($product);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_PRODUCT,
            entityId: $command->productId,
            action: E_AuditAction::ProductCategorySetPrimary,
            changedFields : ["CategoryId"=> $command->categoryId],
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
    }
}