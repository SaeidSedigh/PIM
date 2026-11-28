<?php

declare(strict_types=1);

namespace App\PIM\Domain\Enum\Product;

enum E_ProductStatus: string
{
    case Draft        = 'DRAFT';
    case InReview     = 'IN_REVIEW';
    case Approved     = 'APPROVED';
    case Published    = 'PUBLISHED';
    case Inactive     = 'INACTIVE';
    case Discontinued = 'DISCONTINUED';   // reserved — no transitions in MVP
    case Archived     = 'ARCHIVED';

    public function label(): string
    {
        return match ($this) {
            self::Draft        => 'Draft',
            self::InReview     => 'In review',
            self::Approved     => 'Approved',
            self::Published    => 'Published',
            self::Inactive     => 'Inactive',
            self::Discontinued => 'Discontinued',
            self::Archived     => 'Archived',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft        => 'bg-secondary',
            self::InReview     => 'bg-info text-dark',
            self::Approved     => 'bg-primary',
            self::Published    => 'bg-success',
            self::Inactive     => 'bg-warning text-dark',
            self::Discontinued => 'bg-dark',
            self::Archived     => 'bg-dark',
        };
    }
}