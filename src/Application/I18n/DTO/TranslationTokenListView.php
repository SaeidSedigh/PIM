<?php
declare(strict_types=1);

namespace App\Application\I18n\DTO;

final readonly class TranslationTokenListView
{
    /**
     * @param list<TranslationTokenView>              $tokens
     * @param array<string, LanguageView>             $languages
     * @param array<string, LanguageStatsView>        $stats
     */
    public function __construct(
        public array $tokens,
        public array $languages,
        public array $stats,
        public string $q,
        public ?string $language,
    ) {}

    public function total(): int
    {
        return count($this->tokens);
    }

    public function isEmpty(): bool
    {
        return $this->tokens === [];
    }
}