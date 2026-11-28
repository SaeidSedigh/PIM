<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\CustomClass\M_CustomFeatureTranslation;

interface I_CustomFeatureTranslationRepository
{
    public function save(M_CustomFeatureTranslation $translation): void;
    public function remove(M_CustomFeatureTranslation $translation): void;
}