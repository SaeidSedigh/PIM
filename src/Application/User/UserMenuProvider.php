<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Application\Panel\Menu\MenuItem;
use App\Application\Panel\Menu\MenuProviderInterface;

final class UserMenuProvider implements MenuProviderInterface
{
    public function getMenuItems(): iterable
    {
        yield new MenuItem(
            id: 'products',
            label: 'Products',
            icon: 'box',
            position: 20,
            children: [
                new MenuItem(
                    id: 'products.list',
                    label: 'All Products',
                    route: 'panel_products_index',
                    position: 10,
                ),
                new MenuItem(
                    id: 'products.new',
                    label: 'Add New',
                    route: 'panel_products_new',
                    position: 20,
                ),
            ],
        );

        yield new MenuItem(
            id: 'categories',
            label: 'Categories',
            icon: 'book',
            route: 'panel_categories_index',
            position: 30,
        );

    }
}