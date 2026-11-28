<?php
declare(strict_types=1);

namespace App\Application\I18n\DTO;

final readonly class TranslationTokenView
{
    /** @param array<string, string> $translations */
    public function __construct(
        public string $key,
        public string $encodedKey,
        public array $translations,
    ) {}

    public function hasAllLanguages(array $languageCodes): bool
    {
        foreach ($languageCodes as $code) {
            if (($this->translations[$code] ?? '') === '') {
                return false;
            }
        }
        return true;
    }
}