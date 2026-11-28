<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\Application\CsvImport;

use App\PIM\Application\Command\Application\CsvImport\ImportProductsFromCsvCommand;
use App\PIM\Application\Command\Product\CreateProductCommand;
use App\PIM\Application\CommandHandler\Product\CreateProductHandler;
use App\PIM\Application\Command\ProductTranslation\UpsertProductTranslationCommand;
use App\PIM\Application\CommandHandler\ProductTranslation\UpsertProductTranslationHandler;
use App\PIM\Domain\Repository\I_BrandRepository;
use App\PIM\Domain\Repository\I_ManufacturerRepository;
use App\PIM\Domain\Entity\Product\M_ProductSeo;
use App\PIM\Domain\Enum\Product\E_ProductKind;
use App\PIM\Domain\Enum\Product\E_ProductType;
use App\PIM\Domain\Enum\Product\E_TranslationStatus;
use App\PIM\Domain\Repository\I_ProductRepository;
use App\PIM\Domain\Repository\I_ProductSeoRepository;
use App\Domain\Workstation\Repository\I_WorkstationRepository;

final readonly class ImportProductsFromCsvHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private I_ProductSeoRepository $seos,
        private I_ManufacturerRepository $manufacturers,
        private I_BrandRepository $brands,
        private I_WorkstationRepository $workstations,
        private CreateProductHandler $createProduct,
        private UpsertProductTranslationHandler $upsertTranslation,
    ) {}

    /**
     * @return array{imported: int, skipped: int, failures: array<int, array{row: int, code: string, error: string}>}
     */
    public function __invoke(ImportProductsFromCsvCommand $command): array
    {
        $ws = $this->workstations->findOneById($command->workstationId)
            ?? throw new \DomainException('Workstation not found.');

        $handle = fopen($command->csvPath, 'rb');
        if ($handle === false) {
            throw new \DomainException('Could not open CSV file.');
        }

        // Strip UTF-8 BOM if present
        $firstBytes = fread($handle, 3);
        if ($firstBytes !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $headers = fgetcsv($handle, 0, ',', '"', '\\');
        if ($headers === false) {
            fclose($handle);
            throw new \DomainException('CSV file is empty.');
        }

        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $headers);
        $expected = ['code', 'title (en)', 'slug (en)', 'manufacturer', 'brand', 'gtin',
                     'type', 'kind', 'weight', 'weight uom',
                     'width', 'height', 'depth', 'dimension uom'];
        $missing = array_diff($expected, $headers);
        if ($missing !== []) {
            fclose($handle);
            throw new \DomainException('CSV is missing columns: ' . implode(', ', $missing));
        }

        $idx = array_flip($headers);
        $imported = 0;
        $skipped = 0;
        $failures = [];
        $rowNum = 1;

        while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            $rowNum++;
            if (array_filter($row, fn ($v) => trim((string) $v) !== '') === []) {
                continue;   // blank row
            }

            $code = trim((string) ($row[$idx['code']] ?? ''));
            if ($code === '') {
                $skipped++;
                $failures[] = ['row' => $rowNum, 'code' => '', 'error' => 'Missing code.'];
                continue;
            }

            // Reject duplicates
            if ($this->products->findOneByCode($command->workstationId, $code) !== null) {
                $skipped++;
                $failures[] = ['row' => $rowNum, 'code' => $code, 'error' => 'Code already exists in this workstation.'];
                continue;
            }

            try {
                // Resolve manufacturer (must exist)
                $manufacturerName = trim((string) ($row[$idx['manufacturer']] ?? ''));
                $manufacturerId = null;
                if ($manufacturerName !== '') {
                    $m = $this->manufacturers->findOneByName($command->workstationId, $manufacturerName);
                    if ($m === null) {
                        throw new \DomainException(sprintf('Manufacturer "%s" not found.', $manufacturerName));
                    }
                    $manufacturerId = (int) $m->getId();
                }

                // Resolve brand (must exist + belong to manufacturer)
                $brandName = trim((string) ($row[$idx['brand']] ?? ''));
                $brandId = null;
                if ($brandName !== '') {
                    if ($manufacturerId === null) {
                        throw new \DomainException('Brand specified without manufacturer.');
                    }
                    $b = $this->brands->findOneByName($command->workstationId, $brandName);
                    if ($b === null) {
                        throw new \DomainException(sprintf('Brand "%s" not found.', $brandName));
                    }
                    $brandId = (int) $b->getId();
                }

                $productId = ($this->createProduct)(new CreateProductCommand(
                    workstationId: $command->workstationId,
                    actorUserId: $command->actorUserId,
                    internalProductCode: $code,
                    productType: E_ProductType::tryFrom(strtoupper((string) ($row[$idx['type']] ?? ''))) ?? E_ProductType::Regular,
                    productKind: E_ProductKind::tryFrom(strtoupper((string) ($row[$idx['kind']] ?? ''))) ?? E_ProductKind::Physical,
                    manufacturerId: $manufacturerId,
                    brandId: $brandId,
                    productGtin: trim((string) ($row[$idx['gtin']] ?? '')) ?: null,
                    weight: trim((string) ($row[$idx['weight']] ?? '')) ?: null,
                    weightUom: trim((string) ($row[$idx['weight uom']] ?? '')) ?: null,
                    width: trim((string) ($row[$idx['width']] ?? '')) ?: null,
                    height: trim((string) ($row[$idx['height']] ?? '')) ?: null,
                    depth: trim((string) ($row[$idx['depth']] ?? '')) ?: null,
                    dimensionUom: trim((string) ($row[$idx['dimension uom']] ?? '')) ?: null,
                ));

                // Add English translation + SEO if title is provided
                $title = trim((string) ($row[$idx['title (en)']] ?? ''));
                if ($title !== '') {
                    $slugRaw = trim((string) ($row[$idx['slug (en)']] ?? ''));
                    $slug = $slugRaw !== ''
                        ? $slugRaw
                        : M_ProductSeo::slugify($title) . '-' . M_ProductSeo::slugify($code);

                    if ($this->seos->isSlugTaken($command->workstationId, 'en', $slug, $productId)) {
                        throw new \DomainException(sprintf('Slug "%s" is already used in this workstation.', $slug));
                    }

                    ($this->upsertTranslation)(new UpsertProductTranslationCommand(
                        productId: $productId,
                        language: 'en',
                        title: $title,
                        subtitle: null,
                        shortDescription: null,
                        longDescription: null,
                        marketingText: null,
                        webText: null,
                        translationStatus: E_TranslationStatus::Draft,
                        slug: $slug,
                        seoTitle: null,
                        seoDescription: null,
                        seoKeywords: null,
                    ));
                }

                $imported++;
            } catch (\Throwable $e) {
                $skipped++;
                $failures[] = ['row' => $rowNum, 'code' => $code, 'error' => $e->getMessage()];
            }
        }

        fclose($handle);

        return ['imported' => $imported, 'skipped' => $skipped, 'failures' => $failures];
    }
}