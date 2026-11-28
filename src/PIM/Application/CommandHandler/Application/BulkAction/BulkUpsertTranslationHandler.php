<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\Application\BulkAction;

use App\PIM\Application\Command\Application\BulkAction\BulkUpsertTranslationCommand;
use App\PIM\Application\DTO\Application\BulkAction\BulkActionResult;
use App\PIM\Application\DTO\Application\BulkAction\BulkProductResult;
use App\PIM\Domain\Entity\Product\M_ProductSeo;
use App\PIM\Domain\Entity\Product\M_ProductTranslation;
use App\PIM\Domain\Enum\Product\E_TranslationStatus;
use App\PIM\Domain\Repository\I_ProductRepository;
use App\PIM\Domain\Repository\I_ProductSeoRepository;

final readonly class BulkUpsertTranslationHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private I_ProductSeoRepository $seos,
    ) {}

    public function __invoke(BulkUpsertTranslationCommand $command): BulkActionResult
    {
        $results = [];

        foreach ($command->productIds as $productId) {
            $product = $this->products->findOneById($productId);
            $code = $product?->getInternalProductCode() ?? '#' . $productId;

            try {
                if ($product === null) {
                    throw new \DomainException('Product not found.');
                }

                $existing = $product->getTranslationFor($command->language);
                if ($existing !== null && !$command->overwrite) {
                    throw new \DomainException(sprintf(
                        'Translation (%s) already exists. Enable "overwrite" to replace.',
                        $command->language,
                    ));
                }

                // Generate unique slug: {slugified title}-{slugified code}
                $slugBase = M_ProductSeo::slugify($command->title);
                $codeSuffix = M_ProductSeo::slugify($code);
                $slug = $slugBase . '-' . $codeSuffix;

                if ($this->seos->isSlugTaken(
                    (int) $product->getOwningWorkstation()->getId(),
                    $command->language,
                    $slug,
                    (int) $product->getId(),
                )) {
                    throw new \DomainException(sprintf('Slug "%s" is already in use.', $slug));
                }

                $translation = $existing ?? new M_ProductTranslation();
                if ($existing === null) {
                    $translation->setLanguage($command->language);
                    $product->addTranslation($translation);
                }
                $translation->setTitle($command->title);
                $translation->setShortDescription($command->shortDescription);
                $translation->setTranslationStatus(E_TranslationStatus::Draft);

                $seo = $product->getSeoFor($command->language) ?? new M_ProductSeo();
                if ($product->getSeoFor($command->language) === null) {
                    $seo->setLanguage($command->language);
                    $product->addSeo($seo);
                }
                $seo->setSlug($slug);

                $this->products->save($product);
                $results[] = new BulkProductResult($productId, $code, true, null);
            } catch (\Throwable $e) {
                $results[] = new BulkProductResult($productId, $code, false, $e->getMessage());
            }
        }

        return new BulkActionResult($results);
    }
}