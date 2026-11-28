<?php

declare(strict_types=1);

namespace App\PIM\Application\QueryHandler\Product;

use App\PIM\Application\DTO\Product\ProductApiView;
use App\PIM\Application\Query\Product\GetPublishedProductForApiQuery;
use App\PIM\Application\Service\Api\ProductApiViewFactory;
use App\PIM\Domain\Repository\I_ProductRepository;

final readonly class GetPublishedProductForApiHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private ProductApiViewFactory $factory,
    ) {}

    public function __invoke(GetPublishedProductForApiQuery $query): ProductApiView
    {
        $product = $this->products->findPublishedByCodeForApi($query->code)
            ?? throw new \DomainException('Product not found.');

        return $this->factory->create($product);
    }
}