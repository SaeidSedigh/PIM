<?php
declare(strict_types=1);

namespace App\Application\I18n\QueryHandler;

use App\Application\I18n\DTO\LanguageListView;
use App\Application\I18n\DTO\LanguageStatsView;
use App\Application\I18n\DTO\LanguageView;
use App\Application\I18n\Query\ListLanguagesQuery;
use App\Application\I18n\TranslationBankService;

final readonly class ListLanguagesHandler
{
    public function __construct(private TranslationBankService $bank) {}

    public function __invoke(ListLanguagesQuery $query): LanguageListView
    {
        $rawLanguages = $this->bank->allLanguages();
        $rawStats     = $this->bank->statsPerLanguage();

        $languages = [];
        foreach ($rawLanguages as $code => $meta) {
            $languages[$code] = LanguageView::fromArray($code, $meta);
        }

        $stats = [];
        foreach ($rawStats as $code => $row) {
            $stats[$code] = new LanguageStatsView(
                code: $code,
                label: (string) $row['label'],
                total: (int) $row['total'],
                translated: (int) $row['translated'],
                percent: (float) $row['percent'],
            );
        }

        return new LanguageListView(languages: $languages, stats: $stats);
    }
}