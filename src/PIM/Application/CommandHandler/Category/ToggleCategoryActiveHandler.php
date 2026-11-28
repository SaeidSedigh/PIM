<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\Category;

use App\PIM\Application\Command\Category\ToggleCategoryActiveCommand;
use App\PIM\Domain\Repository\I_CategoryRepository;
use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class ToggleCategoryActiveHandler
{
    public function __construct(
        private I_CategoryRepository $categories,
        private AuditRecorder $audit
        ) {}

    public function __invoke(ToggleCategoryActiveCommand $command): void
    {
        $category = $this->categories->findOneById($command->categoryId)
            ?? throw new \DomainException('Category not found.');

        $category->setIsActive($command->activate);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_CATEGORY,
            entityId: (int) $category->getId(),
            action: E_AuditAction::CategoryToggled,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workStationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->categories->save($category);
    }
}