<?php

namespace App\PIM\Application\QueryHandler\ProductStatusHistory;

use App\PIM\Application\DTO\ProductStatusHistory\ProductStatusHistoryView;
use App\PIM\Application\Query\ProductStatusHistory\GetProductStatusHistoryQuery;
use App\PIM\Domain\Entity\Product\M_ProductStatusHistory;
use App\PIM\Domain\Repository\I_ProductRepository;
use App\PIM\Domain\Repository\I_ProductStatusHistoryRepository;

final readonly class GetProductStatusHistoryHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private I_ProductStatusHistoryRepository $history,
    ) {}

    /** @return ProductStatusHistoryView[] */
    public function __invoke(GetProductStatusHistoryQuery $query): array
    {
        $product = $this->products->findOneById($query->productId)
            ?? throw new \DomainException('Product not found.');

        return array_map(
            fn (M_ProductStatusHistory $h) => new ProductStatusHistoryView(
                id: (int) $h->getId(),
                fromStatus: $h->getFromStatus()?->value,
                fromStatusLabel: $h->getFromStatus()?->label(),
                toStatus: $h->getToStatus()->value,
                toStatusLabel: $h->getToStatus()->label(),
                note: $h->getNote(),
                changedByUsername: $h->getChangedBy()?->getUserIdentifier(),
                changedAt: $h->getChangedAt()->format(\DATE_ATOM),
            ),
            $this->history->findForProduct($product),
        );
    }
}