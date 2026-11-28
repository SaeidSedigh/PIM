<?php

declare(strict_types=1);

namespace App\DAM\Domain\Enum\Asset;

enum E_AssetType: string
{
    case Image    = 'IMAGE';
    case Document = 'DOCUMENT';
    case Video    = 'VIDEO';

    public function label(): string
    {
        return match ($this) {
            self::Image    => 'Image',
            self::Document => 'Document',
            self::Video    => 'Video',
        };
    }
}