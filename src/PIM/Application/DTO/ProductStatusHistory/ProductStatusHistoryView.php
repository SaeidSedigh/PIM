<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\ProductStatusHistory;

final readonly class ProductStatusHistoryView
{
    public function __construct(
        public int $id,
        public ?string $fromStatus,
        public ?string $fromStatusLabel,
        public string $toStatus,
        public string $toStatusLabel,
        public ?string $note,
        public ?string $changedByUsername,
        public string $changedAt,
    ) {}
}