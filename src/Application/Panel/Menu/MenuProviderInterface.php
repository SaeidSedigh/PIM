<?php

declare(strict_types=1);

namespace App\Application\Panel\Menu;

interface MenuProviderInterface
{
    /** @return iterable<MenuItem> */
    public function getMenuItems(): iterable;
}