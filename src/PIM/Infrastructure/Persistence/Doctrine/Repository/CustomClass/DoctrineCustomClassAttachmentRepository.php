<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\CustomClass;

use App\PIM\Domain\Entity\CustomClass\M_CustomClassAttachment;
use App\PIM\Domain\Repository\I_CustomClassAttachmentRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_CustomClassAttachment>
 */
final class DoctrineCustomClassAttachmentRepository extends ServiceEntityRepository implements I_CustomClassAttachmentRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_CustomClassAttachment::class);
    }

    public function findOneById(int $id): ?M_CustomClassAttachment
    {
        return $this->find($id);
    }

    /**
     * One query that loads everything the product detail feature panel needs:
     *  - the class + all its features (ordered)
     *  - feature translations (for labels)
     *  - coded value lists (for dropdowns and multi-selects)
     *  - coded value translations
     *  - the actual filled values for each feature on this product
     *
     * Uses getResult() (not toIterable()) so fetch joins are legal.
     * DISTINCT collapses the row multiplication from the collection joins.
     */
    public function findForProductWithValues(int $productId): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.customClass', 'c')->addSelect('c')
            ->leftJoin('c.features', 'f')->addSelect('f')
            ->leftJoin('f.translations', 'ft')->addSelect('ft')
            ->leftJoin('f.values', 'cv')->addSelect('cv')
            ->leftJoin('cv.translations', 'cvt')->addSelect('cvt')
            ->leftJoin('a.values', 'fv')->addSelect('fv')
            ->andWhere('IDENTITY(a.product) = :pid')
            ->setParameter('pid', $productId)
            ->orderBy('c.name', 'ASC')
            ->addOrderBy('f.sortOrder', 'ASC')
            ->distinct()
            ->getQuery()
            ->getResult();
    }

    public function findOneForProductAndClass(int $productId, int $classId): ?M_CustomClassAttachment
    {
        return $this->createQueryBuilder('a')
            ->andWhere('IDENTITY(a.product) = :pid')
            ->andWhere('IDENTITY(a.customClass) = :cid')
            ->setParameter('pid', $productId)
            ->setParameter('cid', $classId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function countForClass(int $classId): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->andWhere('IDENTITY(a.customClass) = :cid')
            ->setParameter('cid', $classId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function save(M_CustomClassAttachment $attachment): void
    {
        $em = $this->getEntityManager();
        $em->persist($attachment);
        $em->flush();
    }

    public function remove(M_CustomClassAttachment $attachment): void
    {
        $em = $this->getEntityManager();
        $em->remove($attachment);
        $em->flush();
    }
}