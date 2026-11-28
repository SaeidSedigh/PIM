<?php
declare(strict_types=1);

namespace App\Infrastructure\Panel\Menu;

use App\Application\Panel\Menu\PanelMenuRegistry;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

final class PanelMenuPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(PanelMenuRegistry::class)) {
            return;
        }

        $registry = $container->findDefinition(PanelMenuRegistry::class);

        foreach ($container->findTaggedServiceIds('panel.menu_provider') as $id => $tags) {
            $registry->addMethodCall('addProvider', [new Reference($id)]);
        }
    }
}