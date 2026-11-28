<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\Product;

use App\PIM\Domain\Entity\Product\M_ProductSeo;
use App\PIM\Domain\Repository\I_ProductSeoRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_ProductSeo>
 */
final class DoctrineProductSeoRepository extends ServiceEntityRepository implements I_ProductSeoRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_ProductSeo::class);
    }

    public function isSlugTaken(
        int $workstationId,
        string $language,
        string $slug,
        ?int $exceptProductId = null,
    ): bool {
        $qb = $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->join('s.product', 'p')
            ->andWhere('IDENTITY(p.owningWorkstation) = :ws')
            ->andWhere('s.language = :lang')
            ->andWhere('s.slug = :slug')
            ->setParameter('ws', $workstationId)
            ->setParameter('lang', $language)
            ->setParameter('slug', $slug);

        if ($exceptProductId !== null) {
            $qb->andWhere('p.id <> :ex')->setParameter('ex', $exceptProductId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    public function save(M_ProductSeo $seo): void
    {
        $em = $this->getEntityManager();
        $em->persist($seo);
        $em->flush();
    }

    public function remove(M_ProductSeo $seo): void
    {
        $em = $this->getEntityManager();
        $em->remove($seo);
        $em->flush();
    }
}