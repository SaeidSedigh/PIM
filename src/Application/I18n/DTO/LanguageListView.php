<?php
declare(strict_types=1);

namespace App\Application\I18n\DTO;

final readonly class LanguageListView
{
    /**
     * @param array<string, LanguageView>      $languages
     * @param array<string, LanguageStatsView> $stats
     */
    public function __construct(
        public array $languages,
        public array $stats,
    ) {}

    public function canDeleteAny(): bool
    {
        return count($this->languages) > 1;
    }
}