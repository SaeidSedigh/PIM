<?php

declare(strict_types=1);

namespace App\PIM\Domain\Enum\Channel;

enum E_ChannelSyncStatus: string
{
    case Pending  = 'PENDING';
    case Synced   = 'SYNCED';
    case Failed   = 'FAILED';
    case Drifted  = 'DRIFTED';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending sync',
            self::Synced  => 'Synced',
            self::Failed  => 'Failed',
            self::Drifted => 'Drifted',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-warning text-dark',
            self::Synced  => 'bg-success',
            self::Failed  => 'bg-danger',
            self::Drifted => 'bg-info text-dark',
        };
    }

    public function isHealthy(): bool
    {
        return $this === self::Synced;
    }
}