<?php
declare(strict_types=1);

namespace App\Application\I18n\DTO;

final readonly class LanguageStatsView
{
    public function __construct(
        public string $code,
        public string $label,
        public int $total,
        public int $translated,
        public float $percent,
    ) {}

    public function isComplete(): bool
    {
        return $this->total > 0 && $this->translated >= $this->total;
    }

    public function badgeColor(): string
    {
        return match (true) {
            $this->percent >= 100 => 'success',
            $this->percent >= 50  => 'warning',
            default               => 'danger',
        };
    }
}