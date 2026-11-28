<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\ApiToken;

final readonly class CreatedApiTokenResult
{
    /**
     * The raw token is only present in this DTO — it is never stored anywhere
     * after the HTTP response is sent. If the admin loses it, they must revoke
     * and generate a new one.
     */
    public function __construct(
        public string $rawToken,
        public ApiTokenView $view,
    ) {}
}