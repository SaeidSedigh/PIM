<?php

namespace App\DAM\Application\Command\Asset;

final readonly class SetPrimaryAssetCommand
{
    public function __construct(
        public int $productId,
        public int $assetId,
    ) {}
}