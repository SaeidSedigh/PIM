<?php

declare(strict_types=1);

namespace App\DAM\Application\CommandHandler\Asset;

use App\DAM\Application\Command\Asset\RemoveAssetCommand;
use App\DAM\Domain\Enum\Asset\E_AssetType;
use App\DAM\Domain\Repository\I_AssetRepository;

final readonly class RemoveAssetHandler
{
    public function __construct(private I_AssetRepository $assets) {}

    public function __invoke(RemoveAssetCommand $command): void
    {
        $asset = $this->assets->findOneById($command->assetId)
            ?? throw new \DomainException('Asset not found.');

        $wasPrimary = $asset->isPrimary();
        $wasImage   = $asset->getType() === E_AssetType::Image;
        $productId  = $asset->getProduct()?->getId();

        // If deleting the primary image, promote the next image in sort order
        $nextPrimary = null;
        if ($wasPrimary && $wasImage && $productId !== null) {
            $others = $this->assets->findImagesForProduct((int) $productId);
            foreach ($others as $other) {
                if ($other->getId() === $asset->getId()) {
                    continue;
                }
                $nextPrimary = $other;
                break;
            }
        }

        // Detach from product (cascade orphanRemoval triggers delete)
        if ($asset->getProduct() !== null) {
            $asset->getProduct()->removeAsset($asset);
        }
        $this->assets->remove($asset);

        if ($nextPrimary !== null) {
            $nextPrimary->setIsPrimary(true);
            $this->assets->save($nextPrimary);
        }
    }
}