<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\Category;

use App\PIM\Application\Command\Category\MoveCategoryCommand;
use App\PIM\Domain\Repository\I_CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;


final readonly class MoveCategoryHandler
{
    public function __construct(
        private I_CategoryRepository $categories,
        private EntityManagerInterface $em,
        private AuditRecorder $audit
    ) {}

    public function __invoke(MoveCategoryCommand $command): void
    {
        $category = $this->categories->findOneById($command->categoryId)
            ?? throw new \DomainException('Category not found.');

        $newParent = null;
        if ($command->newParentId !== null) {
            $newParent = $this->categories->findOneById($command->newParentId)
                ?? throw new \DomainException('New parent category not found.');
        }

        $oldPath = $category->getPath();

        $this->em->beginTransaction();
        try {
            // Fetch descendants by OLD prefix, before we change the path
            $descendants = $this->categories->findByPathPrefix(
                $oldPath,
                (int) $category->getId(),
            );

            if ($newParent === null) {
                $category->makeRoot();
            } else {
                $category->attachTo($newParent);
            }
            $category->setSortOrder($command->newSortOrder);

            $newPath = $category->getPath();

            foreach ($descendants as $descendant) {
                $descendant->replacePathPrefix($oldPath, $newPath);
            }

            $this->em->flush();
            $this->audit->record(
                entityType: M_AuditLog::ENTITY_CATEGORY,
                entityId: (int) $category->getId(),
                action: E_AuditAction::CategoryMoved,
                actorUserId: $command->actorUserId,
                actorWorkstationId: $command->workStationId ?? null,
                reason: $command->reason ?? null,
            );
            $this->em->commit();
        } catch (\Throwable $e) {
            $this->em->rollback();
            throw $e;
        }
    }
}