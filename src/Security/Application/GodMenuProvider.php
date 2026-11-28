<?php 
namespace App\Security\Application;

use App\Application\Panel\Menu\MenuItem;
use App\Application\Panel\Menu\MenuProviderInterface;
final class GodMenuProvider implements MenuProviderInterface
{
    public function getMenuItems(): iterable
    {
        yield new MenuItem(
            id: 'users',
            label: 'Users',
            icon: 'cog',
            position: 60,
            children: [
                new MenuItem(id: 'users.list', label: 'All Users',  route: 'panel_users_index',   position: 10),
            ],
        );
    }
}