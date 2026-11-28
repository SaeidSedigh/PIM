<?php

namespace App\PIM\Application\QueryHandler\Product;

use App\PIM\Application\DTO\Category\CategoryLinkView;
use App\PIM\Application\DTO\Product\ProductDetailView;
use App\PIM\Application\Query\Product\GetProductQuery;
use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Repository\I_ProductRepository;

final readonly class GetProductHandler
{
    public function __construct(private I_ProductRepository $products) {}

    public function __invoke(GetProductQuery $query): ProductDetailView
    {
        $p = $this->products->findOneById($query->productId)
            ?? throw new \DomainException('Product not found.');

        $categories = [];
        foreach ($p->getCategoryLinks() as $link) {
            $c = $link->getCategory();
            $primary = $c->getTranslationFor('en') ?? $c->getTranslations()->first();
            $categories[] = new CategoryLinkView(
                categoryId: (int) $c->getId(),
                categoryCode: $c->getCode(),
                categoryName: $primary?->getName() ?? '(no translation)',
                categoryPath: $c->getPath(),
                isPrimary: $link->isPrimary(),
                sortOrder: $link->getSortOrder(),
            );
        }

        return new ProductDetailView(
            id: (int) $p->getId(),
            workstationId: (int) $p->getOwningWorkstation()->getId(),
            code: $p->getInternalProductCode(),
            externalProductId: $p->getExternalProductId(),
            manufacturerProductCode: $p->getManufacturerProductCode(),
            gtin: $p->getProductGtin(),
            productType: $p->getProductType()->value,
            productTypeLabel: $p->getProductType()->label(),
            productKind: $p->getProductKind()->value,
            productKindLabel: $p->getProductKind()->label(),
            manufacturerId: $p->getManufacturer()?->getId(),
            manufacturerName: $p->getManufacturerName(),
            brandId: $p->getBrand()?->getId(),
            brandName: $p->getBrandName(),
            weight: $p->getProductWeight(),
            weightUom: $p->getProductWeightUom(),
            width: $p->getProductWidth(),
            height: $p->getProductHeight(),
            depth: $p->getProductDepth(),
            dimensionUom: $p->getProductDimensionUom(),
            volume: $p->getProductVolume(),
            volumeUom: $p->getProductVolumeUom(),
            productStartDate: $p->getProductStartDate()?->format('Y-m-d'),
            isTemplate: $p->isTemplate(),
            productRohs: $p->isProductRohs(),
            productCeMark: $p->isProductCeMark(),
            productSds: $p->isProductSds(),
            productContainsBatteries: $p->isProductContainsBatteries(),
            productReach: $p->isProductReach(),
            status: $p->getStatus()->value,
            statusLabel: $p->getStatus()->label(),
            statusBadgeClass: $p->getStatus()->badgeClass(),
            version: $p->getVersion(),
            createdAt: $p->getCreatedAt()->format(\DATE_ATOM),
            updatedAt: $p->getUpdatedAt()->format(\DATE_ATOM),
            submittedAt: $p->getSubmittedAt()?->format(\DATE_ATOM),
            approvedAt: $p->getApprovedAt()?->format(\DATE_ATOM),
            approvedByUsername: $p->getApprovedByUser()?->getUserIdentifier(),
            categories: $categories,
            primaryCategoryId: $p->getPrimaryCategory()?->getId(),
        );
    }
}