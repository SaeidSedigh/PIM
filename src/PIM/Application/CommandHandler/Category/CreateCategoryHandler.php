<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\Category;

use App\PIM\Application\Command\Category\CreateCategoryCommand;
use App\PIM\Domain\Entity\Category\M_Category;
use App\PIM\Domain\Entity\Category\M_CategoryTranslation;
use App\PIM\Domain\Repository\I_CategoryRepository;
use App\Domain\Workstation\Repository\I_WorkstationRepository;
use Doctrine\ORM\EntityManagerInterface;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class CreateCategoryHandler
{
    public function __construct(
        private I_CategoryRepository $categories,
        private I_WorkstationRepository $workstations,
        private EntityManagerInterface $em,
        private AuditRecorder $audit
    ) {}

    public function __invoke(CreateCategoryCommand $command): int
    {
        $ws = $this->workstations->findOneById($command->workstationId)
            ?? throw new \DomainException('Workstation not found.');

        if ($this->categories->findOneByCode($command->workstationId, strtoupper($command->code)) !== null) {
            throw new \DomainException(sprintf('A category with code "%s" already exists in this workstation.', $command->code));
        }

        $parent = null;
        if ($command->parentId !== null) {
            $parent = $this->categories->findOneById($command->parentId)
                ?? throw new \DomainException('Parent category not found.');
            if ($parent->getOwningWorkstation()->getId() !== $ws->getId()) {
                throw new \DomainException('Parent category belongs to another workstation.');
            }
        }

        $slug = M_CategoryTranslation::slugify($command->name);
        if ($this->categories->isSlugTaken($command->workstationId, $command->language, $slug)) {
            throw new \DomainException('A category with this name already exists in the same language (slug collision).');
        }

        $this->em->beginTransaction();
        try {
            $category = new M_Category();
            $category->assignOwningWorkstation($ws);
            $category->setCode($command->code);
            $category->setSortOrder($command->sortOrder);

            $translation = new M_CategoryTranslation();
            $translation->setLanguage($command->language);
            $translation->setName($command->name);
            $translation->setSlug($slug);
            $translation->setDescription($command->description);
            $category->addTranslation($translation);

            $this->em->persist($category);
            $this->em->flush();   // id assigned

            if ($parent === null) {
                $category->makeRoot();
            } else {
                $category->attachTo($parent);
            }
            $this->em->flush();
            $this->audit->record(
                entityType: M_AuditLog::ENTITY_CATEGORY,
                entityId: (int) $category->getId(),
                action: E_AuditAction::CategoryCreated,
                actorUserId: $command->actorUserId ?? null,
                reason: $command->reason ?? null,
            );
            $this->em->commit();
            return (int) $category->getId();
        } catch (\Throwable $e) {
            $this->em->rollback();
            throw $e;
        }
    }
}