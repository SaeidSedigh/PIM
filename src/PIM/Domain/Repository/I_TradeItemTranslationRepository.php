<?php

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\TradeItem\M_TradeItemTranslation;

interface I_TradeItemTranslationRepository
{
    public function save(M_TradeItemTranslation $translation): void;
    public function remove(M_TradeItemTranslation $translation): void;
}