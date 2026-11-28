<?php

namespace App\PIM\Application\QueryHandler\Brand;

use App\PIM\Application\DTO\Brand\BrandView;

use App\PIM\Application\Query\Brand\ListBrandsQuery;
use App\PIM\Application\Query\Brand\GetBrandQuery;

use App\PIM\Domain\Entity\Brand\M_Brand;

use App\PIM\Domain\Repository\I_BrandRepository;

final readonly class GetBrandHandler
{
    public function __construct(private I_BrandRepository $brands) {}

    public function __invoke(GetBrandQuery $query): BrandView
    {
        $b = $this->brands->findOneById($query->brandId)
            ?? throw new \DomainException('Brand not found.');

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