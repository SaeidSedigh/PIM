<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\CustomClass;

final readonly class CustomClassDetailView
{
    /** @param CustomFeatureView[] $features */
    public function __construct(
        public CustomClassView $class,
        public array $features,
    ) {}
}