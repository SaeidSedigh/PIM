<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\Category;

use App\PIM\Application\Command\Category\RenameCategoryCommand;
use App\PIM\Domain\Entity\Category\M_CategoryTranslation;
use App\PIM\Domain\Repository\I_CategoryRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class RenameCategoryHandler
{
    public function __construct(
        private I_CategoryRepository $categories,
        private AuditRecorder $audit
    ) {}

    public function __invoke(RenameCategoryCommand $command): void
    {
        $category = $this->categories->findOneById($command->categoryId)
            ?? throw new \DomainException('Category not found.');

        $translation = $category->getTranslationFor($command->language);
        if ($translation === null) {
            $translation = new M_CategoryTranslation();
            $translation->setLanguage($command->language);
            $category->addTranslation($translation);
        }

        $slug = $command->slug !== null
            ? $command->slug
            : M_CategoryTranslation::slugify($command->name);

        if ($this->categories->isSlugTaken(
            (int) $category->getOwningWorkstation()->getId(),
            $command->language,
            $slug,
            (int) $category->getId(),
        )) {
            throw new \DomainException('A category with this name already exists in the same language (slug collision).');
        }

        $translation->setName($command->name);
        $translation->setSlug($slug);
        $translation->setDescription($command->description);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_CATEGORY,
            entityId: (int) $category->getId(),
            action: E_AuditAction::CategoryRenamed,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workStationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->categories->save($category);
    }
}