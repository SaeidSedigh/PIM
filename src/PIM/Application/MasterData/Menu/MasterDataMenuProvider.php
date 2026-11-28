<?php

declare(strict_types=1);

namespace App\PIM\Application\MasterData\Menu;

use App\Application\Panel\Menu\MenuItem;
use App\Application\Panel\Menu\MenuProviderInterface;

final class MasterDataMenuProvider implements MenuProviderInterface
{
    public function getMenuItems(): iterable
    {
        yield new MenuItem(
            id: 'master-data',
            label: 'Master Data',
            icon: 'cog',
            position: 20,
            children: [
                new MenuItem(
                    id: 'manufacturers',
                    label: 'Manufacturers',
                    route: 'panel_manufacturers_index',
                    position: 10,
                ),
                new MenuItem(
                    id: 'brands',
                    label: 'Brands',
                    route: 'panel_brands_index',
                    position: 20,
                ),
                new MenuItem(
                    id: 'categories',
                    label: 'Categories',
                    route: 'panel_categories_index',
                    position: 30,
                ),
                new MenuItem(
                    id: 'custom-classes',
                    label: 'Custom Classes',
                    route: 'panel_custom_classes_index',
                    position: 40,
                ),
                new MenuItem(
                    id: 'price-lists',
                    label: 'Price Lists',
                    route: 'panel_price_lists_index',
                    position: 50,
                ),
                new MenuItem(
                    id: 'channels',
                    label: 'Channels',
                    route: 'panel_channels_index',
                    position: 55,
                ),
                new MenuItem(
                    id: 'sync-dlq',
                    label: 'Sync DLQ',
                    route: 'panel_sync_dlq_index',
                    position: 60,
                ),
                new MenuItem(
                    id: 'api-tokens',
                    label: 'API Tokens',
                    route: 'panel_api_tokens_index',
                    position: 90,
                ),
            ],
        );
    }
}