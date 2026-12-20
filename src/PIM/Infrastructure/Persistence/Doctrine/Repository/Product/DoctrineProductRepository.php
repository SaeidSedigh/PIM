<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\Product;

use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Entity\Product\M_ProductCategory;
use App\PIM\Domain\Enum\Product\E_ProductStatus;
use App\PIM\Domain\Repository\I_ProductRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;                 // ← was missing


/**
 * @extends ServiceEntityRepository<M_Product>
 */
final class DoctrineProductRepository extends ServiceEntityRepository implements I_ProductRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_Product::class);
    }

    public function findOneById(int $id): ?M_Product
    {
        return $this->find($id);
    }

    public function findOneByCode(int $workstationId, string $internalCode): ?M_Product
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.internalProductCode = :c')
            ->andWhere('IDENTITY(p.owningWorkstation) = :ws')
            ->andWhere('p.trashedOn IS NULL')
            ->setParameter('c', $internalCode)
            ->setParameter('ws', $workstationId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllFiltered(
        array $statuses = [],
        array $categoryIds = [],
        ?int $manufacturerId = null,
        ?int $brandId = null,
        ?string $search = null,
        int $limit = 100,
        int $offset = 0,
    ): array {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.translations', 't')->addSelect('t')
            ->leftJoin('p.assets', 'a')->addSelect('a')
            ->andWhere('p.trashedOn IS NULL')
            ->orderBy('p.updatedAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if ($statuses !== []) {
            $qb->andWhere('p.status IN (:st)')->setParameter('st', $statuses);
        }
        if ($manufacturerId !== null) {
            $qb->andWhere('IDENTITY(p.manufacturer) = :mid')->setParameter('mid', $manufacturerId);
        }
        if ($brandId !== null) {
            $qb->andWhere('IDENTITY(p.brand) = :bid')->setParameter('bid', $brandId);
        }
        if ($search !== null && $search !== '') {
            $qb->andWhere(
                'p.internalProductCode LIKE :s OR p.productGtin LIKE :s OR p.externalProductId LIKE :s'
            )->setParameter('s', '%' . $search . '%');
        }
        if ($categoryIds !== []) {
            // join product_categories to filter by category
            $qb->innerJoin(M_ProductCategory::class, 'pc', 'WITH', 'pc.product = p')
               ->andWhere('IDENTITY(pc.category) IN (:cids)')
               ->setParameter('cids', $categoryIds)
               ->distinct();
        }

        return $qb->getQuery()->getResult();
    }

    public function iterateFiltered(
        array $statuses = [],
        array $categoryIds = [],
        ?int $manufacturerId = null,
        ?string $manufacturerName = null,
        ?int $brandId = null,
        ?string $brandName = null,
        ?string $search = null,
        ?string $gtin = null,
    ): iterable {
        $qb = $this->baseQueryBuilder(
            $statuses, $categoryIds,
            $manufacturerId, $manufacturerName,
            $brandId, $brandName,
            $search, $gtin,
        );

        return $qb->getQuery()->toIterable();
    }
    
    private function baseQueryBuilder(
        array $statuses,
        array $categoryIds,
        ?int $manufacturerId,
        ?string $manufacturerName,
        ?int $brandId,
        ?string $brandName,
        ?string $search,
        ?string $gtin,
    ): QueryBuilder {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.trashedOn IS NULL')
            ->orderBy('p.updatedAt', 'DESC');

        if ($statuses !== []) {
            $qb->andWhere('p.status IN (:st)')->setParameter('st', $statuses);
        }
        if ($manufacturerId !== null) {
            $qb->andWhere('IDENTITY(p.manufacturer) = :mid')->setParameter('mid', $manufacturerId);
        }
        if ($manufacturerName !== null && $manufacturerName !== '') {
            $qb->andWhere('LOWER(p.manufacturerName) LIKE :mname')
               ->setParameter('mname', '%' . strtolower($manufacturerName) . '%');
        }
        if ($brandId !== null) {
            $qb->andWhere('IDENTITY(p.brand) = :bid')->setParameter('bid', $brandId);
        }
        if ($brandName !== null && $brandName !== '') {
            $qb->andWhere('LOWER(p.brandName) LIKE :bname')
               ->setParameter('bname', '%' . strtolower($brandName) . '%');
        }
        if ($gtin !== null && $gtin !== '') {
            if (str_contains($gtin, '*')) {
                $qb->andWhere('p.productGtin LIKE :gtin')
                   ->setParameter('gtin', str_replace('*', '%', $gtin));
            } else {
                $qb->andWhere('p.productGtin = :gtin')->setParameter('gtin', $gtin);
            }
        }
        if ($search !== null && $search !== '') {
            // Title lives in translations — use EXISTS so we do not need a fetch join
            $qb->andWhere(
                'p.internalProductCode LIKE :s 
                 OR p.productGtin LIKE :s 
                 OR p.externalProductId LIKE :s
                 OR EXISTS (
                     SELECT 1 FROM ' . \App\PIM\Domain\Product\Entity\M_ProductTranslation::class . ' t2
                     WHERE t2.product = p AND t2.title LIKE :s
                 )'
            )->setParameter('s', '%' . $search . '%');
        }
        if ($categoryIds !== []) {
            $qb->andWhere(
                'EXISTS (
                    SELECT 1 FROM ' . \App\PIM\Domain\Product\Entity\M_ProductCategory::class . ' pc
                    WHERE pc.product = p AND IDENTITY(pc.category) IN (:cids)
                )'
            )->setParameter('cids', $categoryIds);
        }

        return $qb;
    }

    public function save(M_Product $product): void
    {
        $em = $this->getEntityManager();
        $em->persist($product);
        $em->flush();
    }
    public function findPublishedForApi(
        ?\DateTimeImmutable $updatedSince,
        int $limit,
        int $offset,
    ): array {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.translations', 't')->addSelect('t')
            ->leftJoin('p.seos', 's')->addSelect('s')
            ->leftJoin('p.assets', 'a')->addSelect('a')
            ->leftJoin('a.translations', 'at')->addSelect('at')
            ->leftJoin('p.categoryLinks', 'cl')->addSelect('cl')
            ->leftJoin('cl.category', 'c')->addSelect('c')
            ->leftJoin('c.translations', 'ct')->addSelect('ct')
            ->leftJoin('p.manufacturer', 'm')->addSelect('m')
            ->leftJoin('p.brand', 'b')->addSelect('b')
            ->leftJoin('p.tradeItems', 'ti')->addSelect('ti')
            ->leftJoin('ti.prices', 'tip')->addSelect('tip')
            ->leftJoin('tip.priceList', 'tipl')->addSelect('tipl')
            ->leftJoin('ti.vatRates', 'tiv')->addSelect('tiv')
            ->leftJoin('ti.translations', 'tit')->addSelect('tit')
            ->leftJoin('p.customClassAttachments', 'cca')->addSelect('cca')
            ->leftJoin('cca.customClass', 'cc')->addSelect('cc')
            ->leftJoin('cc.features', 'ccf')->addSelect('ccf')
            ->leftJoin('ccf.translations', 'ccft')->addSelect('ccft')
            ->leftJoin('ccf.values', 'ccv')->addSelect('ccv')
            ->leftJoin('ccv.translations', 'ccvt')->addSelect('ccvt')
            ->leftJoin('cca.values', 'ccav')->addSelect('ccav')
            ->leftJoin('p.etimClasses', 'ec')->addSelect('ec')
            ->leftJoin('ec.features', 'ecf')->addSelect('ecf')
            ->leftJoin('ecf.featureTranslations', 'ecft')->addSelect('ecft')
            ->leftJoin('ecf.unitTranslations', 'ecut')->addSelect('ecut')
            ->leftJoin('ecf.valueTranslations', 'ecvt')->addSelect('ecvt')
            ->leftJoin('ec.classTranslations', 'ecct')->addSelect('ecct')
            ->leftJoin('ec.groupTranslations', 'ecgt')->addSelect('ecgt')
            ->andWhere('p.status = :status')
            ->andWhere('p.trashedOn IS NULL')
            ->setParameter('status', E_ProductStatus::Published)
            ->orderBy('p.updatedAt', 'ASC');

        if ($updatedSince !== null) {
            $qb->andWhere('p.updatedAt > :since')
            ->setParameter('since', $updatedSince);
        }

        $query = $qb->getQuery();

        $paginator = new \Doctrine\ORM\Tools\Pagination\Paginator(
            $query,
            fetchJoinCollection: true,
        );
        $paginator->setUseOutputWalkers(true);

        // Apply offset/limit to ROOT entities (products), not SQL rows
        $paginator->getQuery()
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        $result = [];
        foreach ($paginator as $product) {
            $result[] = $product;
        }

        return $result;
    }


    public function countPublishedForApi(?\DateTimeImmutable $updatedSince): int
    {
        $qb = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.status = :status')
            ->andWhere('p.trashedOn IS NULL')
            ->setParameter('status', E_ProductStatus::Published);

        if ($updatedSince !== null) {
            $qb->andWhere('p.updatedAt > :since')
               ->setParameter('since', $updatedSince);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    public function findPublishedByCodeForApi(string $code): ?M_Product
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.translations', 't')->addSelect('t')
            ->leftJoin('p.seos', 's')->addSelect('s')
            ->leftJoin('p.assets', 'a')->addSelect('a')
            ->leftJoin('a.translations', 'at')->addSelect('at')
            ->leftJoin('p.categoryLinks', 'cl')->addSelect('cl')
            ->leftJoin('cl.category', 'c')->addSelect('c')
            ->leftJoin('c.translations', 'ct')->addSelect('ct')
            ->leftJoin('p.manufacturer', 'm')->addSelect('m')
            ->leftJoin('p.brand', 'b')->addSelect('b')
            ->leftJoin('p.tradeItems', 'ti')->addSelect('ti')
            ->leftJoin('ti.prices', 'tip')->addSelect('tip')
            ->leftJoin('tip.priceList', 'tipl')->addSelect('tipl')
            ->leftJoin('ti.vatRates', 'tiv')->addSelect('tiv')
            ->leftJoin('ti.translations', 'tit')->addSelect('tit')
            ->leftJoin('p.customClassAttachments', 'cca')->addSelect('cca')
            ->leftJoin('cca.customClass', 'cc')->addSelect('cc')
            ->leftJoin('cc.features', 'ccf')->addSelect('ccf')
            ->leftJoin('ccf.translations', 'ccft')->addSelect('ccft')
            ->leftJoin('ccf.values', 'ccv')->addSelect('ccv')
            ->leftJoin('ccv.translations', 'ccvt')->addSelect('ccvt')
            ->leftJoin('cca.values', 'ccav')->addSelect('ccav')
            ->leftJoin('p.etimClasses', 'ec')->addSelect('ec')
            ->leftJoin('ec.features', 'ecf')->addSelect('ecf')
            ->leftJoin('ecf.featureTranslations', 'ecft')->addSelect('ecft')
            ->leftJoin('ecf.unitTranslations', 'ecut')->addSelect('ecut')
            ->leftJoin('ecf.valueTranslations', 'ecvt')->addSelect('ecvt')
            ->leftJoin('ec.classTranslations', 'ecct')->addSelect('ecct')
            ->leftJoin('ec.groupTranslations', 'ecgt')->addSelect('ecgt')
            ->andWhere('p.internalProductCode = :code')
            ->andWhere('p.status = :status')
            ->andWhere('p.trashedOn IS NULL')
            ->setParameter('code', $code)
            ->setParameter('status', E_ProductStatus::Published)
            ->distinct()
            ->getQuery()
            ->getOneOrNullResult();
    }
}