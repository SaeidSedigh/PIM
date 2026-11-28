<?php

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\TradeItem;

use App\PIM\Domain\Entity\TradeItem\M_TradeItemTranslation;
use App\PIM\Domain\Repository\I_TradeItemTranslationRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_TradeItemTranslation>
 */
final class DoctrineTradeItemTranslationRepository extends ServiceEntityRepository implements I_TradeItemTranslationRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_TradeItemTranslation::class);
    }

    public function save(M_TradeItemTranslation $translation): void
    {
        $em = $this->getEntityManager();
        $em->persist($translation);
        $em->flush();
    }

    public function remove(M_TradeItemTranslation $translation): void
    {
        $em = $this->getEntityManager();
        $em->remove($translation);
        $em->flush();
    }
}