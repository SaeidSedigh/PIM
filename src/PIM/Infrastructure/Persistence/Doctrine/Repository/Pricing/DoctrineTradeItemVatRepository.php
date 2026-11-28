<?php

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\Pricing;

use App\PIM\Domain\Entity\Pricing\M_TradeItemVat;
use App\PIM\Domain\Repository\I_TradeItemVatRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_TradeItemVat>
 */
final class DoctrineTradeItemVatRepository extends ServiceEntityRepository implements I_TradeItemVatRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_TradeItemVat::class);
    }

    public function findAllForTradeItem(int $tradeItemId): array
    {
        return $this->createQueryBuilder('v')
            ->andWhere('IDENTITY(v.tradeItem) = :tid')
            ->setParameter('tid', $tradeItemId)
            ->orderBy('v.countryCode', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneForTradeItem(int $tradeItemId, string $countryCode): ?M_TradeItemVat
    {
        return $this->createQueryBuilder('v')
            ->andWhere('IDENTITY(v.tradeItem) = :tid')
            ->andWhere('v.countryCode = :cc')
            ->setParameter('tid', $tradeItemId)
            ->setParameter('cc', strtoupper($countryCode))
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function save(M_TradeItemVat $vat): void
    {
        $em = $this->getEntityManager();
        $em->persist($vat);
        $em->flush();
    }

    public function remove(M_TradeItemVat $vat): void
    {
        $em = $this->getEntityManager();
        $em->remove($vat);
        $em->flush();
    }
}