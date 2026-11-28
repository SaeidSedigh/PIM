<?php

declare(strict_types=1);

namespace App\Infrastructure\Panel\Twig;

use App\Application\Panel\Notification\NotificationRegistry;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class PanelNotificationExtension extends AbstractExtension
{
    public function __construct(private readonly NotificationRegistry $registry) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('panel_notifications', [$this, 'getNotifications']),
            new TwigFunction('panel_notification_count', [$this, 'count']),
        ];
        return [
            new TwigFunction('panel_notifications', [$this, 'notifications']),
            new TwigFunction('panel_unread_notifications', [$this, 'unreadCount']),
        ];
    }
    
    public function getNotifications(): array
    {
        return $this->registry->all();
    }

    public function notifications(int $limit = 50): array
    {
        return array_map(static fn ($n) => [
            'id'        => $n->id,
            'title'     => $n->title,
            'body'      => $n->body,
            'level'     => $n->level->value,
            'link'      => $n->link,
            'read'      => $n->read,
            'source'    => $n->source,
            'createdAt' => $n->createdAt?->format(\DATE_ATOM),
        ], $this->registry->all($limit));
    }

    public function count(): int
    {
        return count($this->registry->all());
    }
    
    public function unreadCount(): int
    {
        return $this->registry->unreadCount();
    }
}