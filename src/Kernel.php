<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

use Symfony\Component\DependencyInjection\ContainerBuilder;

use App\Application\Panel\Menu\MenuProviderInterface;
use App\Application\Panel\Notification\I_NotificationProviderInterface;


class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    /**
     * @return list<string> An array of allowed values for APP_ENV
     */
    private function getAllowedEnvs(): array
    {
        return ['prod', 'dev', 'test'];
    }
    protected function build(ContainerBuilder $container): void
    {
        $container->registerForAutoconfiguration(MenuProviderInterface::class) -> addTag('panel.menu_provider');
        $container->registerForAutoconfiguration(I_NotificationProviderInterface::class) ->addTag ('panel.notification_provider');

        $container->addCompilerPass(new \App\PIM\Application\Service\Channel\ChannelAdapterPass());
        $container->addCompilerPass(new \App\Infrastructure\Panel\Menu\PanelMenuPass());
        $container->addCompilerPass(new \App\Infrastructure\Panel\Notification\PanelNotificationPass());
    }

}