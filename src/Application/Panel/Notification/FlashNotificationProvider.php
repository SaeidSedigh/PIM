<?php

declare(strict_types=1);

namespace App\Application\Panel\Notification;

use Symfony\Component\HttpFoundation\RequestStack;

final class FlashNotificationProvider implements I_NotificationProviderInterface
{
    public function __construct(private readonly RequestStack $requestStack) {}

    public function getNotifications(): iterable
    {
        $request = $this->requestStack->getCurrentRequest();
        if (!$request?->hasSession()) {
            return;
        }

        foreach ($request->getSession()->getFlashBag()->peekAll() as $type => $messages) {
            $level = match ($type) {
                'error'   => NotificationLevel::Danger,
                'warning' => NotificationLevel::Warning,
                'success' => NotificationLevel::Success,
                default   => NotificationLevel::Info,
            };

            foreach ($messages as $i => $message) {
                yield new Notification(
                    id: sprintf('flash.%s.%d', $type, $i),
                    title: ucfirst($type),
                    body: (string) $message,
                    level: $level,
                    source: 'flash',
                );
            }
        }
    }
}