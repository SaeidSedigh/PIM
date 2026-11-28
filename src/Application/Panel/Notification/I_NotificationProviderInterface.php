<?php

declare(strict_types=1);

namespace App\Application\Panel\Notification;

interface I_NotificationProviderInterface
{
    /** @return iterable<Notification> */
    public function getNotifications(): iterable;
}