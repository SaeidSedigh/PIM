<?php
declare(strict_types=1);

namespace App\Application\I18n\QueryHandler;

use App\Application\I18n\DTO\TranslationTokenDetailView;
use App\Application\I18n\Query\GetTranslationTokenQuery;
use App\Application\I18n\TranslationBankService;

final readonly class GetTranslationTokenHandler
{
    public function __construct(private TranslationBankService $bank) {}

    public function __invoke(GetTranslationTokenQuery $query): ?TranslationTokenDetailView
    {
        $translations = $this->bank->findToken($query->key);
        if ($translations === null) {
            return null;
        }

        return new TranslationTokenDetailView(
            key: $query->key,
            encodedKey: ListTranslationTokensHandler::encodeKey($query->key),
            translations: $translations,
        );
    }
}