<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\Category;

use App\PIM\Domain\Entity\Category\M_Category;
use App\PIM\Domain\Entity\Category\M_CategoryTranslation;

use App\PIM\Domain\Repository\I_CategoryRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_Category>
 */
final class DoctrineCategoryRepository extends ServiceEntityRepository implements I_CategoryRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_Category::class);
    }

    public function findOneById(int $id): ?M_Category
    {
        return $this->find($id);
    }

    public function findOneByCode(int $workstationId, string $code): ?M_Category
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.code = :code')
            ->andWhere('IDENTITY(c.owningWorkstation) = :ws')
            ->setParameter('code', $code)
            ->setParameter('ws', $workstationId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.path', 'ASC')
            ->addOrderBy('c.sortOrder', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findChildrenOf(?int $parentId): array
    {
        $qb = $this->createQueryBuilder('c')
            ->orderBy('c.sortOrder', 'ASC')
            ->addOrderBy('c.id', 'ASC');

        if ($parentId === null) {
            $qb->andWhere('c.parent IS NULL');
        } else {
            $qb->andWhere('IDENTITY(c.parent) = :pid')->setParameter('pid', $parentId);
        }

        return $qb->getQuery()->getResult();
    }

    public function findDescendantsOf(M_Category $category): array
    {
        return $this->findByPathPrefix($category->getPath(), (int) $category->getId());
    }

    public function findByPathPrefix(string $prefix, ?int $excludeId = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->andWhere('c.path LIKE :prefix')
            ->setParameter('prefix', $prefix . '%')
            ->orderBy('c.path', 'ASC');

        if ($excludeId !== null) {
            $qb->andWhere('c.id <> :ex')->setParameter('ex', $excludeId);
        }

        return $qb->getQuery()->getResult();
    }

    public function isSlugTaken(int $workstationId, string $language, string $slug, ?int $exceptCategoryId = null): bool
    {
        $qb = $this->getEntityManager()->createQueryBuilder()
            ->select('COUNT(t.id)')
            ->from(M_CategoryTranslation::class, 't')
            ->join('t.category', 'c')
            ->andWhere('IDENTITY(c.owningWorkstation) = :ws')
            ->andWhere('t.language = :lang')
            ->andWhere('t.slug = :slug')
            ->setParameter('ws', $workstationId)
            ->setParameter('lang', $language)
            ->setParameter('slug', $slug);

        if ($exceptCategoryId !== null) {
            $qb->andWhere('c.id <> :ex')->setParameter('ex', $exceptCategoryId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    public function save(M_Category $category): void
    {
        $em = $this->getEntityManager();
        $em->persist($category);
        $em->flush();
    }

    public function remove(M_Category $category): void
    {
        $em = $this->getEntityManager();
        $em->remove($category);
        $em->flush();
    }
}