<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\TradeItem;

use App\PIM\Domain\Entity\TradeItem\M_TradeItem;
use App\PIM\Domain\Repository\I_TradeItemRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_TradeItem>
 */
final class DoctrineTradeItemRepository extends ServiceEntityRepository implements I_TradeItemRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_TradeItem::class);
    }

    public function findOneById(int $id): ?M_TradeItem
    {
        return $this->find($id);
    }

    public function findOneByCode(int $productId, string $internalCode): ?M_TradeItem
    {
        return $this->createQueryBuilder('t')
            ->andWhere('IDENTITY(t.product) = :pid')
            ->andWhere('t.internalCode = :c')
            ->setParameter('pid', $productId)
            ->setParameter('c', $internalCode)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllForProduct(int $productId): array
    {
        return $this->createQueryBuilder('t')
            ->leftJoin('t.translations', 'tr')->addSelect('tr')
            ->andWhere('IDENTITY(t.product) = :pid')
            ->setParameter('pid', $productId)
            ->orderBy('t.internalCode', 'ASC')
            ->distinct()
            ->getQuery()
            ->getResult();
    }

    public function countForProduct(int $productId): int
    {
        return (int) $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->andWhere('IDENTITY(t.product) = :pid')
            ->setParameter('pid', $productId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function save(M_TradeItem $item): void
    {
        $em = $this->getEntityManager();
        $em->persist($item);
        $em->flush();
    }

    public function remove(M_TradeItem $item): void
    {
        $em = $this->getEntityManager();
        $em->remove($item);
        $em->flush();
    }
}