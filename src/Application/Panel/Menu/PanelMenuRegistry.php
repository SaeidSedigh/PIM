<?php

declare(strict_types=1);

namespace App\Application\Panel\Menu;

final class PanelMenuRegistry
{
    /** @var MenuProviderInterface[] */
    private array $providers = [];

    /** @param iterable<MenuProviderInterface> $providers */
    public function __construct(iterable $providers = [])
    {
        foreach ($providers as $provider) {
            $this->addProvider($provider);
        }
    }
    
    public function addProvider(MenuProviderInterface $provider): void
    {
        $this->providers[] = $provider;
    }

    /** @return MenuItem[] */
    public function all(): array
    {
        $items = [];
        foreach ($this->providers as $provider) {
            foreach ($provider->getMenuItems() as $item) {
                $items[] = $item;
            }
        }
        
        usort($items, static fn (MenuItem $a, MenuItem $b) => $a->position <=> $b->position);

        return $items;
    }
}