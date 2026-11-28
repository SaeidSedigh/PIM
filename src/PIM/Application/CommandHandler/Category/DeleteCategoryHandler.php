<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\Category;

use App\PIM\Application\Command\Category\DeleteCategoryCommand;
use App\PIM\Domain\Repository\I_CategoryRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class DeleteCategoryHandler
{
    public function __construct(private I_CategoryRepository $categories,
    private AuditRecorder $audit) {}

    public function __invoke(DeleteCategoryCommand $command): void
    {
        $category = $this->categories->findOneById($command->categoryId)
            ?? throw new \DomainException('Category not found.');

        $children = $this->categories->findChildrenOf((int) $category->getId());
        if ($children !== []) {
            throw new \DomainException('Cannot delete a category that has children. Move or delete them first.');
        }
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_CATEGORY,
            entityId: (int) $category->getId(),
            action: E_AuditAction::CategoryDeleted,
            actorUserId: $command->actorUserId ?? null,
            actorWorkstationId: $command->workStationId ?? null,
            reason: $command->reason ?? null,
        );
        // When products exist, add: if ($this->products->countForCategory($cat) > 0) throw …
        $this->categories->remove($category);
    }
}