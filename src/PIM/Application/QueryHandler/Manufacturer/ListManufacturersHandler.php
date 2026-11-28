<?php

namespace App\PIM\Application\QueryHandler\Manufacturer;

use App\PIM\Application\DTO\Manufacturer\ManufacturerView;
use App\PIM\Application\Query\Manufacturer\ListManufacturersQuery;
use App\PIM\Domain\Entity\Manufacturer\M_Manufacturer;
use App\PIM\Domain\Repository\I_BrandRepository;
use App\PIM\Domain\Repository\I_ManufacturerRepository;

final readonly class ListManufacturersHandler
{
    public function __construct(
        private I_ManufacturerRepository $manufacturers,
        private I_BrandRepository $brands,
    ) {}

    /** @return ManufacturerView[] */
    public function __invoke(ListManufacturersQuery $query): array
    {
        return array_map(
            fn (M_Manufacturer $m) => $this->toView($m),
            $this->manufacturers->findAllOrdered($query->onlyActive),
        );
    }

    private function toView(M_Manufacturer $m): ManufacturerView
    {
        return new ManufacturerView(
            id: (int) $m->getId(),
            workstationId: (int) $m->getOwningWorkstation()->getId(),
            name: $m->getName(),
            countryCode: $m->getCountryCode(),
            externalId: $m->getExternalId(),
            isActive: $m->isActive(),
            brandCount: $this->brands->countForManufacturer((int) $m->getId()),
            createdAt: $m->getCreatedAt()->format(\DATE_ATOM),
        );
    }
}