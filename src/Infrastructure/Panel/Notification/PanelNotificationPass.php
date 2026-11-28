<?php

declare(strict_types=1);

namespace App\Infrastructure\Panel\Notification;

use App\Application\Panel\Notification\NotificationRegistry;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

final class PanelNotificationPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(NotificationRegistry::class)) {
            return;
        }

        $def = $container->getDefinition(NotificationRegistry::class);

        foreach (array_keys($container->findTaggedServiceIds('panel.notification_provider')) as $id) {
            $def->addMethodCall('addProvider', [new Reference($id)]);
        }
        
    }
}