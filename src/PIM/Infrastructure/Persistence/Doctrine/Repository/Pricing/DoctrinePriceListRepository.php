<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\Pricing;

use App\PIM\Domain\Entity\Pricing\M_PriceList;
use App\PIM\Domain\Repository\I_PriceListRepository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_PriceList>
 */
final class DoctrinePriceListRepository extends ServiceEntityRepository implements I_PriceListRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_PriceList::class);
    }

    public function findOneById(int $id): ?M_PriceList
    {
        return $this->find($id);
    }

    public function findOneByCode(int $workstationId, string $code): ?M_PriceList
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.code = :c')
            ->andWhere('IDENTITY(p.owningWorkstation) = :ws')
            ->setParameter('c', strtoupper($code))
            ->setParameter('ws', $workstationId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllOrdered(bool $onlyActive = false): array
    {
        $qb = $this->createQueryBuilder('p')
            ->orderBy('p.isDefault', 'DESC')
            ->addOrderBy('p.name', 'ASC');
        if ($onlyActive) {
            $qb->andWhere('p.isActive = :a')->setParameter('a', true);
        }
        return $qb->getQuery()->getResult();
    }

    public function findDefault(): ?M_PriceList
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.isDefault = :d')
            ->andWhere('p.isActive = :a')
            ->setParameter('d', true)
            ->setParameter('a', true)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function makeDefault(M_PriceList $list): void
    {
        $em = $this->getEntityManager();
        // Unset any other default
        foreach ($this->findBy(['isDefault' => true]) as $other) {
            if ($other->getId() !== $list->getId()) {
                $other->setIsDefault(false);
                $em->persist($other);
            }
        }
        $list->setIsDefault(true);
        $em->persist($list);
        $em->flush();
    }

    public function save(M_PriceList $list): void
    {
        $em = $this->getEntityManager();
        $em->persist($list);
        $em->flush();
    }

    public function remove(M_PriceList $list): void
    {
        // Prevent deleting a price list that still has prices
        $prices = $this->getEntityManager()
            ->getRepository(\App\PIM\Domain\Entity\Pricing\M_TradeItemPrice::class)
            ->count(['priceList' => $list]);
        if ($prices > 0) {
            throw new \DomainException(sprintf(
                'Cannot delete price list "%s": it has %d price(s) across trade items. Delete those prices first.',
                $list->getCode(),
                $prices,
            ));
        }
        $em = $this->getEntityManager();
        $em->remove($list);
        $em->flush();
    }
}