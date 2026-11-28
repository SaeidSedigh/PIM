<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\CustomClass;

use App\PIM\Domain\Entity\CustomClass\M_CustomClassDefinition;
use App\PIM\Domain\Repository\I_CustomClassRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_CustomClassDefinition>
 */
final class DoctrineCustomClassRepository extends ServiceEntityRepository implements I_CustomClassRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_CustomClassDefinition::class);
    }

    public function findOneById(int $id): ?M_CustomClassDefinition
    {
        return $this->find($id);
    }

    public function findOneByCode(int $workstationId, string $code): ?M_CustomClassDefinition
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.code = :code')
            ->andWhere('IDENTITY(c.owningWorkstation) = :ws')
            ->setParameter('code', strtoupper($code))
            ->setParameter('ws', $workstationId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllOrdered(bool $includeDeprecated = false): array
    {
        $qb = $this->createQueryBuilder('c')
            ->leftJoin('c.features', 'f')->addSelect('f')
            ->orderBy('c.name', 'ASC');

        if (!$includeDeprecated) {
            $qb->andWhere('c.isDeprecated = :d')->setParameter('d', false);
        }

        return $qb->getQuery()->getResult();
    }

    public function save(M_CustomClassDefinition $class): void
    {
        $em = $this->getEntityManager();
        $em->persist($class);
        $em->flush();
    }

    public function remove(M_CustomClassDefinition $class): void
    {
        $em = $this->getEntityManager();
        $em->remove($class);
        $em->flush();
    }
}