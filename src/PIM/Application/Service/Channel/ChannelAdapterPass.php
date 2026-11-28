<?php

declare(strict_types=1);

namespace App\PIM\Application\Service\Channel;

use App\PIM\Application\Service\Channel\ChannelAdapterRegistry;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

final class ChannelAdapterPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(ChannelAdapterRegistry::class)) {
            return;
        }

        $def = $container->getDefinition(ChannelAdapterRegistry::class);
        foreach (array_keys($container->findTaggedServiceIds('pim.channel_adapter')) as $id) {
            $def->addMethodCall('addAdapter', [new Reference($id)]);
        }
    }
}