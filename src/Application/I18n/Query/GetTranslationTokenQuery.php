<?php
declare(strict_types=1);

namespace App\Application\I18n\Query;

final readonly class GetTranslationTokenQuery
{
    public function __construct(public string $key) {}
}