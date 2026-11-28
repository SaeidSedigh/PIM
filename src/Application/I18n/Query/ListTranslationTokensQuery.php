<?php
declare(strict_types=1);

namespace App\Application\I18n\Query;

final readonly class ListTranslationTokensQuery
{
    public function __construct(
        public string $q = '',
        public ?string $language = null,
    ) {}
}