<?php

namespace App\PIM\Application\QueryHandler\Brand;

use App\PIM\Application\DTO\Brand\BrandView;
use App\PIM\Application\Query\Brand\ListBrandsQuery;
use App\PIM\Domain\Entity\Brand\M_Brand;
use App\PIM\Domain\Repository\I_BrandRepository;

final readonly class ListBrandsHandler
{
    public function __construct(private I_BrandRepository $brands) {}

    /** @return BrandView[] */
    public function __invoke(ListBrandsQuery $query): array
    {
        return array_map(
            fn (M_Brand $b) => $this->toView($b),
            $this->brands->findAllOrdered($query->manufacturerId, $query->onlyActive),
        );
    }

    private function toView(M_Brand $b): BrandView
    {
        return new BrandView(
            id: (int) $b->getId(),
            workstationId: (int) $b->getOwningWorkstation()->getId(),
            name: $b->getName(),
            manufacturerId: (int) $b->getManufacturer()->getId(),
            manufacturerName: $b->getManufacturer()->getName(),
            logoUrl: $b->getLogoUrl(),
            isActive: $b->isActive(),
            createdAt: $b->getCreatedAt()->format(\DATE_ATOM),
        );
    }
}