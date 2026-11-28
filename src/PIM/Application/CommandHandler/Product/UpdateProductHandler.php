<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\Product;

use App\PIM\Application\Command\Product\UpdateProductCommand;
use App\PIM\Domain\Repository\I_BrandRepository;
use App\PIM\Domain\Repository\I_ManufacturerRepository;
use App\PIM\Domain\Repository\I_ProductRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;


final readonly class UpdateProductHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private I_ManufacturerRepository $manufacturers,
        private I_BrandRepository $brands,
        private readonly AuditRecorder $audit,
    ) {}

    public function __invoke(UpdateProductCommand $command): void
    {
        $product = $this->products->findOneById($command->productId)
            ?? throw new \DomainException('Product not found.');

        if (in_array($product->getStatus()->value, ['PUBLISHED', 'ARCHIVED'], true)) {
            // Allowed but requires re-publish per US-2.2 — the UI warns; the handler allows.
        }

        $product->setProductType($command->productType);
        $product->setProductKind($command->productKind);
        $product->setExternalProductId($command->externalProductId);
        $product->setManufacturerProductCode($command->manufacturerProductCode);
        $product->setProductGtin($command->productGtin);
        $product->setIsTemplate($command->isTemplate);

        $manufacturer = null;
        if ($command->manufacturerId !== null) {
            $manufacturer = $this->manufacturers->findOneById($command->manufacturerId)
                ?? throw new \DomainException('Manufacturer not found.');
        }
        $product->setManufacturer($manufacturer);   // also clears brand if null

        if ($command->brandId !== null && $manufacturer !== null) {
            $brand = $this->brands->findOneById($command->brandId)
                ?? throw new \DomainException('Brand not found.');
            $product->setBrand($brand);
        } else {
            $product->setBrand(null);
        }

        $product->setProductWeight($command->weight, $command->weightUom);
        $product->setDimensions($command->width, $command->height, $command->depth, $command->dimensionUom);
        $product->setProductVolume($command->volume, $command->volumeUom);
        $product->setProductStartDate($command->productStartDate);

        $product->setProductRohs($command->productRohs);
        $product->setProductCeMark($command->productCeMark);
        $product->setProductSds($command->productSds);
        $product->setProductContainsBatteries($command->productContainsBatteries);
        $product->setProductReach($command->productReach);

        $product->bumpVersion();
        $this->products->save($product);
        
        $before = ['status_code' => $product->getStatus()->value];

        $this->audit->recordChange(
            entityType: M_AuditLog::ENTITY_PRODUCT,
            entityId: $product->getId(),
            action: E_AuditAction::ProductUpdated,
            before: $before,
            after: ['status_code' => $product->getStatus()->value],
            actorUserId: $command->actorUserId
        );
    }
}