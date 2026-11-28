<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\CustomClass\M_CustomClassAttachment;

interface I_CustomClassAttachmentRepository
{
    public function findOneById(int $id): ?M_CustomClassAttachment;

    /**
     * Eager-loads the class, its features (with translations and coded values),
     * and all feature values. Used by the product detail panel — a single query
     * produces everything the template needs.
     *
     * @return M_CustomClassAttachment[]
     */
    public function findForProductWithValues(int $productId): array;

    public function findOneForProductAndClass(int $productId, int $classId): ?M_CustomClassAttachment;

    /** How many products currently use this class (for "in use" warnings before delete). */
    public function countForClass(int $classId): int;

    public function save(M_CustomClassAttachment $attachment): void;
    public function remove(M_CustomClassAttachment $attachment): void;
}