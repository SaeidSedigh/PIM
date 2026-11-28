<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\CustomClass\M_CustomValueTranslation;

interface I_CustomValueTranslationRepository
{
    public function save(M_CustomValueTranslation $translation): void;
    public function remove(M_CustomValueTranslation $translation): void;
}