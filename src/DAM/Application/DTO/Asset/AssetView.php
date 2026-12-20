<?php

declare(strict_types=1);

namespace App\DAM\Application\DTO\Asset;

final readonly class AssetView
{
    /**
     * @param array<string, AssetTranslationView> $translations        locale => translation
     * @param string[]                            $translatedLanguages ordered list of locale codes present on this asset
     */
    public function __construct(
        public int    $id,
        public int    $productId,
        public string $type,
        public string $typeLabel,
        public string $sourceType,
        public ?string $sourceUrl,
        public ?string $publicUrl,
        public ?string $mimeType,
        public ?int    $widthPx,
        public ?int    $heightPx,
        public ?int    $sizeBytes,
        public bool    $isPrimary,
        public bool    $forInternalUse,
        public int     $sortOrder,
        public string  $createdAt,
        public array   $translations,
        public array   $translatedLanguages,
    ) {}

    /**
     * A single alt text for the HTML alt="..." attribute. Alt is one string by
     * spec, so we cannot put all languages there — this returns the first
     * non-empty alt among the translations (English is tried first by
     * convention, then the remaining locales in order). The full set is
     * rendered separately in the template.
     */
    public function defaultAltText(): string
    {
        if (isset($this->translations['en']) && $this->translations['en']->altText !== null) {
            return $this->translations['en']->altText;
        }
        foreach ($this->translatedLanguages as $code) {
            $alt = $this->translations[$code]->altText ?? null;
            if ($alt !== null && $alt !== '') {
                return $alt;
            }
        }
        return '';
    }
}