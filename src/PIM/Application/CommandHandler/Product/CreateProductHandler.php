<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\Product;

use App\PIM\Application\Command\Product\CreateProductCommand;
use App\PIM\Domain\Repository\I_BrandRepository;
use App\PIM\Domain\Repository\I_ManufacturerRepository;
use App\PIM\Domain\Repository\I_ProductRepository;
use App\PIM\Domain\Entity\Product\M_Product;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

use App\Domain\User\Repository\I_UserRepository;
use App\Domain\Workstation\Repository\I_WorkstationRepository;

final readonly class CreateProductHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private I_WorkstationRepository $workstations,
        private I_UserRepository $users,
        private I_ManufacturerRepository $manufacturers,
        private I_BrandRepository $brands,
        private AuditRecorder $audit
    ) {}

    public function __invoke(CreateProductCommand $command): int
    {
        $ws = $this->workstations->findOneById($command->workstationId)
            ?? throw new \DomainException('Workstation not found.');

        if ($this->products->findOneByCode($command->workstationId, $command->internalProductCode) !== null) {
            throw new \DomainException(sprintf(
                'A product with code "%s" already exists in this workstation.',
                $command->internalProductCode
            ));
        }

        $actor = $this->users->findOneById($command->actorUserId)
            ?? throw new \DomainException('Acting user not found.');

        $product = new M_Product();
        $product->assignOwningWorkstation($ws);
        $product->setCreatedByUser($actor);
        $product->setInternalProductCode($command->internalProductCode);
        $product->setProductType($command->productType);
        $product->setProductKind($command->productKind);
        $product->setExternalProductId($command->externalProductId);
        $product->setManufacturerProductCode($command->manufacturerProductCode);
        $product->setProductGtin($command->productGtin);
        $product->setIsTemplate($command->isTemplate);

        if ($command->manufacturerId !== null) {
            $m = $this->manufacturers->findOneById($command->manufacturerId)
                ?? throw new \DomainException('Manufacturer not found.');
            $product->setManufacturer($m);
        }

        if ($command->brandId !== null) {
            $b = $this->brands->findOneById($command->brandId)
                ?? throw new \DomainException('Brand not found.');
            $product->setBrand($b);
        }

        $product->setProductWeight($command->weight, $command->weightUom);
        $product->setDimensions($command->width, $command->height, $command->depth, $command->dimensionUom);
        $product->setProductVolume($command->volume, $command->volumeUom);
        $product->setProductStartDate($command->productStartDate);

        $this->products->save($product);
        
        
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_PRODUCT,
            entityId: (int) $product->getId(),
            action: E_AuditAction::ProductCreated,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->actorWorkstationId ?? $command->workstationId,
            reason: $command->reason ?? null,
        );
        return (int) $product->getId();
    }
}