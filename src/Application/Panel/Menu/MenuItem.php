<?php

declare(strict_types=1);

namespace App\Application\Panel\Menu;

final class MenuItem
{
    /**
     * @param MenuItem[] $children
     * @param array<string, mixed> $routeParams
     */
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly ?string $icon = null,          // icon key, e.g. 'home', 'box', 'tag'
        public readonly ?string $route = null,         // Symfony route name (if link)
        public readonly array  $routeParams = [],
        public readonly ?string $href = null,          // or a raw href (external / '#')
        public readonly array  $children = [],
        public readonly ?string $badge = null,         // '4', 'New', …
        public readonly string $badgeColor = 'danger',
        public readonly int    $position = 100,        // lower = higher up
        public readonly array  $extra = [],            // any extra data attributes
    ) {}
}