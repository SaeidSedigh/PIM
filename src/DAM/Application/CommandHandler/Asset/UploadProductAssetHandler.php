<?php

declare(strict_types=1);

namespace App\DAM\Application\CommandHandler\Asset;

use App\DAM\Application\Command\Asset\UploadProductAssetCommand;
use App\DAM\Domain\Entity\Asset\M_Asset;
use App\DAM\Domain\Enum\Asset\E_AssetSourceType;
use App\DAM\Domain\Enum\Asset\E_AssetType;
use App\PIM\Domain\Repository\I_ProductRepository;
use App\DAM\Domain\Entity\Asset\M_AssetTranslation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class UploadProductAssetHandler
{
    private const MAX_FILE_SIZE_BYTES = 50 * 1024 * 1024;
    private const MAX_FILES_PER_BATCH = 20;

    public function __construct(
        private I_ProductRepository $products,
        private EntityManagerInterface $em,
        #[Autowire('%kernel.project_dir%/var/storage')]
        private string $storageRoot,
        private AuditRecorder $audit
    ) {}

    /**
     * @return array{uploaded: int, errors: list<string>}
     */
    public function __invoke(UploadProductAssetCommand $command): array
    {
        $product = $this->products->findOneById($command->productId)
            ?? throw new \DomainException('Product not found.');

        if ($command->files === []) {
            throw new \DomainException('No files selected.');
        }

        if (count($command->files) > self::MAX_FILES_PER_BATCH) {
            throw new \DomainException(sprintf(
                'Maximum %d files per upload.',
                self::MAX_FILES_PER_BATCH,
            ));
        }

        $productDir = $this->storageRoot . '/products/' . $command->productId;
        if (!is_dir($productDir)
            && !mkdir($productDir, 0755, true)
            && !is_dir($productDir)
        ) {
            throw new \RuntimeException('Could not create storage directory: ' . $productDir);
        }

        $ws = $product->getOwningWorkstation();
        $existingImages = count($product->getImageAssets());
        $uploaded = 0;
        $errors = [];

        foreach ($command->files as $file) {
            $translations = $command->translations;
            if (!$file->isValid()) {
                $errors[] = $file->getClientOriginalName() . ': upload failed.';
                continue;
            }

            // ─── CAPTURE EVERYTHING FROM THE TEMP FILE BEFORE move() ───
            // After move(), the temp file is gone and any filesystem read
            // (getSize, getMimeType, guessExtension, getimagesize on the
            //  original path) will fail with "stat failed".
            $size = $file->getSize();
            if ($size === false) {
                $errors[] = $file->getClientOriginalName() . ': cannot determine file size.';
                continue;
            }

            $mime = (string) $file->getMimeType();
            $isImage = str_starts_with($mime, 'image/');
            $isVideo = str_starts_with($mime, 'video/');

            if (!$isImage && !$isVideo) {
                $errors[] = $file->getClientOriginalName() . ': unsupported type.';
                continue;
            }

            if ($size > self::MAX_FILE_SIZE_BYTES) {
                $errors[] = $file->getClientOriginalName() . ': exceeds 50 MB.';
                continue;
            }

            $ext = $file->guessExtension() ?: ($isVideo ? 'mp4' : 'jpg');
            $originalName = $file->getClientOriginalName();

            $filename = sprintf(
                '%s_%s.%s',
                $isImage ? 'img' : 'vid',
                bin2hex(random_bytes(8)),
                $ext,
            );

            try {
                $file->move($productDir, $filename);
            } catch (\Throwable $e) {
                $errors[] = $originalName . ': ' . $e->getMessage();
                continue;
            }

            // ─── FROM HERE ON, READ FROM THE MOVED FILE ON DISK ───
            // The temp file is gone. Use the moved path for anything that
            // needs filesystem access (getimagesize, fopen, etc.).
            $movedPath = $productDir . '/' . $filename;
            $storageKey = 'products/' . $command->productId . '/' . $filename;

            $asset = new M_Asset();
            $asset->assignOwningWorkstation($ws);
            $asset->setType($isVideo ? E_AssetType::Video : E_AssetType::Image);
            $asset->setSourceType(E_AssetSourceType::File);
            $asset->setStorageKey($storageKey);
            $asset->setMimeType($mime);
            $asset->setSizeBytes($size);            // ← use captured value

            if ($isImage) {
                $dimensions = @getimagesize($movedPath);   // ← read from moved file
                if ($dimensions !== false) {
                    $asset->setWidthPx((int) $dimensions[0]);
                    $asset->setHeightPx((int) $dimensions[1]);
                }
            }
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
            // Primary: explicit checkbox wins over the "first image auto-primary" rule.
            // Only the first uploaded file gets the flag — a single checkbox can't
            // mark several as primary.
            if ($command->setAsPrimary && $i === 0) {
                $this->assetRepo->clearPrimaryForProduct($command->productId);
                $asset->setIsPrimary(true);
            }
            $isFirstImage = $isImage && $existingImages === 0;
            $asset->setIsPrimary($isFirstImage);
            $asset->setSortOrder($existingImages + $uploaded);

            $this->em->persist($asset);
            $product->addAsset($asset);
            $uploaded++;

            if ($isImage) {
                $existingImages++;
            }
        }
        
        $this->em->flush();
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_CustomFeature,
            entityId: $command->productId,
            action: E_AuditAction::Created,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        return ['uploaded' => $uploaded, 'errors' => $errors];
    }
}

