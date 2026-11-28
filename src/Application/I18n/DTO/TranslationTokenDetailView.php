<?php
declare(strict_types=1);

namespace App\Application\I18n\DTO;

final readonly class TranslationTokenDetailView
{
    /** @param array<string, string> $translations */
    public function __construct(
        public string $key,
        public string $encodedKey,
        public array $translations,
    ) {}
}