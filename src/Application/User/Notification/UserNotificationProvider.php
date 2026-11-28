<?php

declare(strict_types=1);

namespace App\Application\User\Notification;

use App\Application\Panel\Notification\M_Notification;
use App\Application\Panel\Notification\E_NotificationLevel;
use App\Application\Panel\Notification\I_NotificationProviderInterface;
use App\Domain\Product\Repository\ProductRepository;

final class UserNotificationProvider implements I_NotificationProviderInterface
{
    // public function __construct(private readonly ProductRepository $products) {}

    public function getNotifications(): iterable
    {
        yield new M_Notification(
            id: 'godPanel.userCreated',
            title: 'User has created',
            body: sprintf('%d a new user created in workstation.'),
            level: E_NotificationLevel::Info,
            link: '/system/god',
            createdAt: new \DateTimeImmutable('-2 hours'),
            source: 'GodPanel',
        );
    }
}