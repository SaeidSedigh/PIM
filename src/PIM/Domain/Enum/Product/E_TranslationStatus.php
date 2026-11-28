<?php

declare(strict_types=1);

namespace App\PIM\Domain\Enum\Product;

enum E_TranslationStatus: string
{
    case Draft    = 'DRAFT';
    case InReview = 'IN_REVIEW';
    case Approved = 'APPROVED';

    public function label(): string
    {
        return match ($this) {
            self::Draft    => 'Draft',
            self::InReview => 'In review',
            self::Approved => 'Approved',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft    => 'bg-secondary',
            self::InReview => 'bg-info text-dark',
            self::Approved => 'bg-success',
        };
    }
}