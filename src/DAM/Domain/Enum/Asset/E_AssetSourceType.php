<?php

declare(strict_types=1);

namespace App\DAM\Domain\Enum\Asset;

enum E_AssetSourceType: string
{
    case Url  = 'URL';
    case File = 'FILE';   // reserved for Phase 2 upload

    public function label(): string
    {
        return match ($this) {
            self::Url  => 'URL',
            self::File => 'File',
        };
    }
}