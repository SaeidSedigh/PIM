<?php

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\Pricing;

use App\PIM\Domain\Entity\Pricing\M_TradeItemPrice;
use App\PIM\Domain\Repository\I_TradeItemPriceRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_TradeItemPrice>
 */
final class DoctrineTradeItemPriceRepository extends ServiceEntityRepository implements I_TradeItemPriceRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_TradeItemPrice::class);
    }

    public function findOneById(int $id): ?M_TradeItemPrice
    {
        return $this->find($id);
    }

    public function findAllForTradeItem(int $tradeItemId): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.priceList', 'pl')->addSelect('pl')
            ->andWhere('IDENTITY(p.tradeItem) = :tid')
            ->setParameter('tid', $tradeItemId)
            ->orderBy('pl.isDefault', 'DESC')
            ->addOrderBy('pl.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneForTradeItemAndList(int $tradeItemId, int $priceListId): ?M_TradeItemPrice
    {
        return $this->createQueryBuilder('p')
            ->andWhere('IDENTITY(p.tradeItem) = :tid')
            ->andWhere('IDENTITY(p.priceList) = :plid')
            ->setParameter('tid', $tradeItemId)
            ->setParameter('plid', $priceListId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function save(M_TradeItemPrice $price): void
    {
        $em = $this->getEntityManager();
        $em->persist($price);
        $em->flush();
    }

    public function remove(M_TradeItemPrice $price): void
    {
        $em = $this->getEntityManager();
        $em->remove($price);
        $em->flush();
    }
}