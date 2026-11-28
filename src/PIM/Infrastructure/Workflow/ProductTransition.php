<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Workflow;

use App\PIM\Domain\Enum\Product\E_ProductStatus;

final class ProductTransition
{
    public const SUBMIT    = 'submit';
    public const APPROVE   = 'approve';
    public const REJECT    = 'reject';
    public const PUBLISH   = 'publish';
    public const UNPUBLISH = 'unpublish';
    public const REPUBLISH = 'republish';
    public const ARCHIVE   = 'archive';

    /**
     * @return array<string, array{
     *     label: string,
     *     from: list<E_ProductStatus>,
     *     to: E_ProductStatus,
     *     voter_attribute: string,
     *     requires_note: bool,
     * }>
     */
    public static function definitions(): array
    {
        return [
            self::SUBMIT => [
                'label'           => 'Submit for review',
                'from'            => [E_ProductStatus::Draft],
                'to'              => E_ProductStatus::InReview,
                'voter_attribute' => 'PRODUCT_SUBMIT',
                'requires_note'   => false,
            ],
            self::APPROVE => [
                'label'           => 'Approve',
                'from'            => [E_ProductStatus::InReview],
                'to'              => E_ProductStatus::Approved,
                'voter_attribute' => 'PRODUCT_APPROVE',
                'requires_note'   => false,
            ],
            self::REJECT => [
                'label'           => 'Reject',
                'from'            => [E_ProductStatus::InReview, E_ProductStatus::Approved],
                'to'              => E_ProductStatus::Draft,
                'voter_attribute' => 'PRODUCT_REJECT',
                'requires_note'   => true,
            ],
            self::PUBLISH => [
                'label'           => 'Publish',
                'from'            => [E_ProductStatus::Approved],
                'to'              => E_ProductStatus::Published,
                'voter_attribute' => 'PRODUCT_PUBLISH',
                'requires_note'   => false,
            ],
            self::UNPUBLISH => [
                'label'           => 'Unpublish',
                'from'            => [E_ProductStatus::Published],
                'to'              => E_ProductStatus::Inactive,
                'voter_attribute' => 'PRODUCT_UNPUBLISH',
                'requires_note'   => false,
            ],
            self::REPUBLISH => [
                'label'           => 'Republish',
                'from'            => [E_ProductStatus::Inactive],
                'to'              => E_ProductStatus::Published,
                'voter_attribute' => 'PRODUCT_PUBLISH',
                'requires_note'   => false,
            ],
            self::ARCHIVE => [
                'label'           => 'Archive',
                'from'            => [E_ProductStatus::Inactive],
                'to'              => E_ProductStatus::Archived,
                'voter_attribute' => 'PRODUCT_ARCHIVE',
                'requires_note'   => false,
            ],
        ];
    }

    /** @return string[] transition keys allowed from the current status */
    public static function allowedFrom(E_ProductStatus $status): array
    {
        $allowed = [];
        foreach (self::definitions() as $key => $def) {
            if (in_array($status, $def['from'], true)) {
                $allowed[] = $key;
            }
        }
        return $allowed;
    }
}