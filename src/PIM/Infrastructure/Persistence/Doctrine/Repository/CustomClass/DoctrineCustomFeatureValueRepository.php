<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\CustomClass;

use App\PIM\Domain\Entity\CustomClass\M_CustomFeatureValue;
use App\PIM\Domain\Repository\I_CustomFeatureValueRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_CustomFeatureValue>
 */
final class DoctrineCustomFeatureValueRepository extends ServiceEntityRepository implements I_CustomFeatureValueRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_CustomFeatureValue::class);
    }

    public function findOneById(int $id): ?M_CustomFeatureValue
    {
        return $this->find($id);
    }

    public function findByAttachment(int $attachmentId): array
    {
        return $this->createQueryBuilder('v')
            ->andWhere('IDENTITY(v.attachment) = :aid')
            ->setParameter('aid', $attachmentId)
            ->getQuery()
            ->getResult();
    }

    public function save(M_CustomFeatureValue $value): void
    {
        $em = $this->getEntityManager();
        $em->persist($value);
        $em->flush();
    }

    public function remove(M_CustomFeatureValue $value): void
    {
        $em = $this->getEntityManager();
        $em->remove($value);
        $em->flush();
    }
}