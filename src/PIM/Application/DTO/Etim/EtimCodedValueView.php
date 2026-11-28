<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Etim;

final readonly class EtimCodedValueView
{
    public function __construct(
        public string $code,
        public string $description,
    ) {}
}