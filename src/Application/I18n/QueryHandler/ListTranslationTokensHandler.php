<?php
declare(strict_types=1);

namespace App\Application\I18n\QueryHandler;

use App\Application\I18n\DTO\LanguageStatsView;
use App\Application\I18n\DTO\LanguageView;
use App\Application\I18n\DTO\TranslationTokenListView;
use App\Application\I18n\DTO\TranslationTokenView;
use App\Application\I18n\Query\ListTranslationTokensQuery;
use App\Application\I18n\TranslationBankService;

final readonly class ListTranslationTokensHandler
{
    public function __construct(private TranslationBankService $bank) {}

    public function __invoke(ListTranslationTokensQuery $query): TranslationTokenListView
    {
        $rawTokens    = $this->bank->search($query->q, $query->language);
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

        $tokens = [];
        foreach ($rawTokens as $key => $translations) {
            $tokens[] = new TranslationTokenView(
                key: (string) $key,
                encodedKey: self::encodeKey((string) $key),
                translations: $translations,
            );
        }

        return new TranslationTokenListView(
            tokens: $tokens,
            languages: $languages,
            stats: $stats,
            q: $query->q,
            language: $query->language,
        );
    }

    public static function encodeKey(string $key): string
    {
        return rtrim(strtr(base64_encode($key), '+/', '-_'), '=');
    }
}