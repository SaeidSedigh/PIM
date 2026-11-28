<?php
namespace App\DAM\Application\CommandHandler\Asset;

use App\DAM\Application\Command\Asset\SetPrimaryAssetCommand;
use App\DAM\Domain\Enum\Asset\E_AssetType;
use App\DAM\Domain\Repository\I_AssetRepository;

final readonly class SetPrimaryAssetHandler
{
    public function __construct(private I_AssetRepository $assets) {}

    public function __invoke(SetPrimaryAssetCommand $command): void
    {
        $asset = $this->assets->findOneById($command->assetId)
            ?? throw new \DomainException('Asset not found.');

        if ($asset->getProduct()?->getId() !== $command->productId) {
            throw new \DomainException('Asset does not belong to this product.');
        }

        if ($asset->getType() !== E_AssetType::Image) {
            throw new \DomainException('Only images can be marked as primary.');
        }

        foreach ($this->assets->findImagesForProduct($command->productId) as $img) {
            $shouldBePrimary = $img->getId() === $asset->getId();
            if ($img->isPrimary() !== $shouldBePrimary) {
                $img->setIsPrimary($shouldBePrimary);
                $this->assets->save($img);
            }
        }
    }
}