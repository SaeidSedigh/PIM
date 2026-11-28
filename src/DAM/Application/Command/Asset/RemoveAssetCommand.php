<?php

namespace App\DAM\Application\Command\Asset;

final readonly class RemoveAssetCommand
{
    public function __construct(public int $assetId) {}
}