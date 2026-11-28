<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\Product;

use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Entity\Product\M_ProductStatusHistory;
use App\PIM\Domain\Repository\I_ProductStatusHistoryRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_ProductStatusHistory>
 */
final class DoctrineProductStatusHistoryRepository extends ServiceEntityRepository implements I_ProductStatusHistoryRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_ProductStatusHistory::class);
    }

    public function findForProduct(M_Product $product): array
    {
        return $this->createQueryBuilder('h')
            ->andWhere('h.product = :p')
            ->setParameter('p', $product)
            ->orderBy('h.changedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function save(M_ProductStatusHistory $history): void
    {
        $em = $this->getEntityManager();
        $em->persist($history);
        $em->flush();
    }
}