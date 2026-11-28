<?php

declare(strict_types=1);

namespace App\DAM\Application\Command\Asset;

use Symfony\Component\HttpFoundation\File\UploadedFile;

final readonly class UploadProductAssetCommand
{
    /**
     * @param UploadedFile[] $files
     */
    public function __construct(
        public int $productId,
        public array $files,
    ) {}
}