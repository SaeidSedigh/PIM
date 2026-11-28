<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\ProductTranslation;

use App\PIM\Application\Command\ProductTranslation\UpsertProductTranslationCommand;
use App\PIM\Domain\Entity\Product\M_ProductSeo;
use App\PIM\Domain\Entity\Product\M_ProductTranslation;
use App\PIM\Domain\Repository\I_ProductRepository;
use App\PIM\Domain\Repository\I_ProductSeoRepository;
use App\PIM\Domain\Repository\I_ProductTranslationRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class UpsertProductTranslationHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private I_ProductTranslationRepository $translations,
        private I_ProductSeoRepository $seos,
        private AuditRecorder $audit
    ) {}

    public function __invoke(UpsertProductTranslationCommand $command): void
    {
        $product = $this->products->findOneById($command->productId)
            ?? throw new \DomainException('Product not found.');

        $wsId = (int) $product->getOwningWorkstation()->getId();

        // Slug uniqueness (per workstation, per language)
        if ($this->seos->isSlugTaken($wsId, $command->language, $command->slug, (int) $product->getId())) {
            throw new \DomainException(sprintf(
                'Slug "%s" is already used by another product in this workstation for language "%s".',
                $command->slug,
                $command->language,
            ));
        }

        // --- Translation ---
        $translation = $product->getTranslationFor($command->language);
        if ($translation === null) {
            $translation = new M_ProductTranslation();
            $translation->setLanguage($command->language);
            $product->addTranslation($translation);
        }

        $translation->setTitle($command->title);
        $translation->setSubtitle($command->subtitle);
        $translation->setShortDescription($command->shortDescription);
        $translation->setLongDescription($command->longDescription);
        $translation->setMarketingText($command->marketingText);
        $translation->setWebText($command->webText);
        $translation->setTranslationStatus($command->translationStatus);

        // --- SEO (same language) ---
        $seo = $product->getSeoFor($command->language);
        if ($seo === null) {
            $seo = new M_ProductSeo();
            $seo->setLanguage($command->language);
            $product->addSeo($seo);
        }
        $seo->setSlug($command->slug);
        $seo->setSeoTitle($command->seoTitle);
        $seo->setSeoDescription($command->seoDescription);
        $seo->setSeoKeywords($command->seoKeywords);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_PRODUCT,
            entityId: $command->productId,
            action: E_AuditAction::ProductTranslationUpserted,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        // Persist + flush in one transaction (cascade from product)
        $this->products->save($product);
    }
}