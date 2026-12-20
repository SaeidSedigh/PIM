<?php

declare(strict_types=1);

namespace App\DAM\Application\CommandHandler\Asset;

use App\DAM\Application\Command\Asset\AddProductImageByUrlCommand;
use App\DAM\Domain\Entity\Asset\M_Asset;
use App\DAM\Domain\Entity\Asset\M_AssetTranslation;
use App\DAM\Domain\Enum\Asset\E_AssetSourceType;
use App\DAM\Domain\Enum\Asset\E_AssetType;
use App\DAM\Domain\Repository\I_AssetRepository;
use App\PIM\Domain\Repository\I_ProductRepository;

final readonly class AddProductImageByUrlHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private I_AssetRepository $assets,
    ) {}

    public function __invoke(AddProductImageByUrlCommand $command): int
    {
        $product = $this->products->findOneById($command->productId)
            ?? throw new \DomainException('Product not found.');

        // Count existing image assets to determine sort order and auto-primary
        $existingImages = $this->assets->findImagesForProduct((int) $product->getId());

        $asset = new M_Asset();
        $asset->assignOwningWorkstation($product->getOwningWorkstation());
        $asset->setType(E_AssetType::Image);
        $asset->setSourceType(E_AssetSourceType::Url);
        $asset->setSourceUrl($command->sourceUrl);
        $asset->setMimeType($this->guessMimeType($command->sourceUrl));
        $asset->setSortOrder(count($existingImages));
        $asset->setForInternalUse($command->forInternalUse);

        // Auto-primary: first image, or explicitly requested
        $isFirst = count($existingImages) === 0;
        $asset->setIsPrimary($isFirst || $command->setAsPrimary);

        if ($command->altTextEn !== null && trim($command->altTextEn) !== '') {
            $t = new M_AssetTranslation();
            $t->setLanguage('en');
            $t->setAltText($command->altTextEn);
            $asset->addTranslation($t);
        }
        $translations = $command->translations;

        // Fold the legacy altTextEn into the map if it was provided.
        if ($command->altTextEn !== null && $command->altTextEn !== '') {
            $translations['en'] ??= ['alt' => null, 'title' => null, 'description' => null];
            $translations['en']['alt'] ??= $command->altTextEn;
        }

        foreach ($translations as $locale => $fields) {
            $alt   = isset($fields['alt'])         ? trim((string) $fields['alt'])         : '';
            $title = isset($fields['title'])       ? trim((string) $fields['title'])       : '';
            $desc  = isset($fields['description']) ? trim((string) $fields['description']) : '';

            if ($alt === '' && $title === '' && $desc === '') {
                continue;
            }

            $tr = new M_AssetTranslation();
            $tr->setLanguage($locale);
            if ($alt   !== '') { $tr->setAltText($alt); }
            if ($title !== '') { $tr->setTitle($title); }
            if ($desc  !== '') { $tr->setDescription($desc); }

            $asset->addTranslation($tr);
        }
        $product->addAsset($asset);

        $translations = $command->translations;
        // Fold the legacy altTextEn into the map if it was provided.
        if ($command->altTextEn !== null && $command->altTextEn !== '') {
            $translations['en'] ??= ['alt' => null, 'title' => null, 'description' => null];
            $translations['en']['alt'] ??= $command->altTextEn;
        }

        foreach ($translations as $locale => $fields) {
            $alt   = isset($fields['alt'])         ? trim((string) $fields['alt'])         : '';
            $title = isset($fields['title'])       ? trim((string) $fields['title'])       : '';
            $desc  = isset($fields['description']) ? trim((string) $fields['description']) : '';

            if ($alt === '' && $title === '' && $desc === '') {
                continue;
            }

            $tr = new M_AssetTranslation();
            $tr->setLanguage($locale);
            if ($alt   !== '') { $tr->setAltText($alt); }
            if ($title !== '') { $tr->setTitle($title); }
            if ($desc  !== '') { $tr->setDescription($desc); }

            $asset->addTranslation($tr);
        }
        // If this is meant to be primary, unset any existing primary image first
        if ($asset->isPrimary()) {
            foreach ($existingImages as $img) {
                if ($img->isPrimary()) {
                    $img->setIsPrimary(false);
                    $this->assets->save($img);
                }
            }
        }

        // Persist via product cascade
        $this->products->save($product);

        return (int) $asset->getId();
    }

    private function guessMimeType(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?: '';
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png'         => 'image/png',
            'gif'         => 'image/gif',
            'webp'        => 'image/webp',
            'svg'         => 'image/svg+xml',
            'avif'        => 'image/avif',
            'bmp'         => 'image/bmp',
            'tiff', 'tif' => 'image/tiff',
            default       => 'image/*',
        };
    }
}