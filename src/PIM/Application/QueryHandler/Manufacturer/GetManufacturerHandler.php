<?php

namespace App\PIM\Application\QueryHandler\Manufacturer;

use App\PIM\Application\DTO\Manufacturer\ManufacturerView;

use App\PIM\Application\Query\Manufacturer\GetManufacturerQuery;

use App\PIM\Domain\Repository\I_BrandRepository;
use App\PIM\Domain\Repository\I_ManufacturerRepository;

final readonly class GetManufacturerHandler
{
    public function __construct(
        private I_ManufacturerRepository $manufacturers,
        private I_BrandRepository $brands,
    ) {}

    public function __invoke(GetManufacturerQuery $query): ManufacturerView
    {
        $m = $this->manufacturers->findOneById($query->manufacturerId)
            ?? throw new \DomainException('Manufacturer not found.');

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