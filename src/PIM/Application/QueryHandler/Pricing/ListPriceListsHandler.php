<?php

namespace App\PIM\Application\QueryHandler\Pricing;

use App\PIM\Application\DTO\Pricing\PriceListView;
use App\PIM\Application\Query\Pricing\ListPriceListsQuery;
use App\PIM\Domain\Entity\Pricing\M_PriceList;
use App\PIM\Domain\Entity\Pricing\M_TradeItemPrice;
use App\PIM\Domain\Repository\I_PriceListRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class ListPriceListsHandler
{
    public function __construct(
        private I_PriceListRepository $priceLists,
        private EntityManagerInterface $em,
    ) {}

    /** @return PriceListView[] */
    public function __invoke(ListPriceListsQuery $query): array
    {
        $items = $this->priceLists->findAllOrdered($query->onlyActive);

        return array_map(
            fn (M_PriceList $l) => new PriceListView(
                id: (int) $l->getId(),
                code: $l->getCode(),
                name: $l->getName(),
                currency: $l->getCurrency(),
                countryCode: $l->getCountryCode(),
                channelId: $l->getChannel()?->getId(),
                channelCode: $l->getChannel()?->getCode(),
                channelName: $l->getChannel()?->getName(),
                isDefault: $l->isDefault(),
                isActive: $l->isActive(),
                priceCount: $this->em->getRepository(M_TradeItemPrice::class)->count(['priceList' => $l]),
                createdAt: $l->getCreatedAt()->format(\DATE_ATOM),
            ),
            $items,
        );
    }
}