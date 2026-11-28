<?php

namespace App\PIM\Application\QueryHandler\CustomClass;

use App\PIM\Application\DTO\CustomClass\CustomClassView;
use App\PIM\Application\Query\CustomClass\ListCustomClassesQuery;
use App\PIM\Domain\Entity\CustomClass\M_CustomClassDefinition;
use App\PIM\Domain\Repository\I_CustomClassAttachmentRepository;
use App\PIM\Domain\Repository\I_CustomClassRepository;

final readonly class ListCustomClassesHandler
{
    public function __construct(
        private I_CustomClassRepository $classes,
        private I_CustomClassAttachmentRepository $attachments,
    ) {}

    /** @return CustomClassView[] */
    public function __invoke(ListCustomClassesQuery $query): array
    {
        $items = $this->classes->findAllOrdered($query->includeDeprecated);

        return array_map(
            fn (M_CustomClassDefinition $c) => new CustomClassView(
                id: (int) $c->getId(),
                workstationId: (int) $c->getOwningWorkstation()->getId(),
                code: $c->getCode(),
                name: $c->getName(),
                description: $c->getDescription(),
                isDeprecated: $c->isDeprecated(),
                featureCount: $c->getFeatures()->count(),
                attachmentCount: $this->attachments->countForClass((int) $c->getId()),
                createdAt: $c->getCreatedAt()->format(\DATE_ATOM),
            ),
            $items,
        );
    }
}