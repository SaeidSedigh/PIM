<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Product;

final readonly class ProductApiView
{
    /**
     * @param array<string, array{
     *     title: string,
     *     short_description: ?string,
     *     long_description: ?string,
     *     slug: ?string,
     *     seo_title: ?string,
     *     seo_description: ?string
     * }> $translations
     * @param list<array{url: string, is_primary: bool, alt: string}> $images
     * @param array{amount: string, currency: string, on_request: bool}|null $price
     * @param list<array{code: string, name: string, is_primary: bool}> $categories
     */
    public function __construct(
        public int $id,
        public string $code,
        public string $status,
        public string $type,
        public string $kind,
        public bool $isDigital,
        public ?string $gtin,
        public ?string $manufacturer,
        public ?string $brand,
        public array $translations,
        public array $images,
        public ?array $price,
        public array $categories,
        public string $createdAt,
        public string $updatedAt,
    ) {}
}