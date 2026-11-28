<?php

declare(strict_types=1);

namespace App\Application\Panel\Notification;

final class NotificationRegistry
{
    /** @var NotificationProviderInterface[] */
    private array $providers = [];

    /** @param iterable<I_NotificationProviderInterface> $providers */
    public function __construct(iterable $providers = [])
    {
        foreach ($providers as $provider) {
            $this->addProvider($provider);
        }
    }
    
    public function addProvider(I_NotificationProviderInterface $provider): void
    {
        $this->providers[] = $provider;
    }

    /**
     * @return M_Notification[]
     */
    public function all(): array
    {
        $out = [];
        foreach ($this->providers as $provider) {
            foreach ($provider->getNotifications() as $notification) {
                $out[] = $notification;
            }
        }
        // Most recent first
        usort($out, static fn(M_Notification $a, M_Notification $b) =>
            ($b->createdAt?->getTimestamp() ?? 0) <=> ($a->createdAt?->getTimestamp() ?? 0)
        );
        return $out;
    }

    public function unreadCount(): int
    {
        return count(array_filter($this->all(), static fn (M_Notification $n) => $n->isUnread()));
    }
}