<?php

declare(strict_types=1);

namespace App\Application\Panel\Notification;

enum E_NotificationLevel: string
{
    case Info    = 'info';
    case Success = 'success';
    case Warning = 'warning';
    case Danger  = 'danger';

    public function icon(): string
    {
        return match ($this) {
            self::Info    => 'info',
            self::Success => 'check',
            self::Warning => 'alert',
            self::Danger  => 'error',
        };
    }
}