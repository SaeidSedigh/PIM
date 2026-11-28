<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\Application\BulkAction;

final readonly class BulkActionResult
{
    /** @param BulkProductResult[] $results */
    public function __construct(public array $results) {}

    public function succeeded(): int
    {
        return count(array_filter($this->results, fn (BulkProductResult $r) => $r->success));
    }

    public function failed(): int
    {
        return count(array_filter($this->results, fn (BulkProductResult $r) => !$r->success));
    }

    /** @return BulkProductResult[] */
    public function failures(): array
    {
        return array_values(array_filter($this->results, fn (BulkProductResult $r) => !$r->success));
    }

    public function isEmpty(): bool
    {
        return $this->results === [];
    }
}