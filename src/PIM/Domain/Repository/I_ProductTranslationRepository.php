<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\Product\M_ProductTranslation;

interface I_ProductTranslationRepository
{
    public function save(M_ProductTranslation $translation): void;
    public function remove(M_ProductTranslation $translation): void;
}