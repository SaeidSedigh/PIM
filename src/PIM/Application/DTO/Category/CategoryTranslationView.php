<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Category;

final readonly class CategoryTranslationView
{
    public function __construct(
        public string $language,
        public string $name,
        public string $slug,
        public ?string $description,
        public ?string $metaTitle,
        public ?string $metaDescription,
    ) {}
}