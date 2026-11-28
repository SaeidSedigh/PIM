<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\CustomClass\M_CustomFeatureValue;

interface I_CustomFeatureValueRepository
{
    public function findOneById(int $id): ?M_CustomFeatureValue;

    /** @return M_CustomFeatureValue[] */
    public function findByAttachment(int $attachmentId): array;

    public function save(M_CustomFeatureValue $value): void;
    public function remove(M_CustomFeatureValue $value): void;
}