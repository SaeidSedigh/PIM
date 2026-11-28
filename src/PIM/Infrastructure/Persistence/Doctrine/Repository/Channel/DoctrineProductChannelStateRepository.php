<?php

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\Channel;

use App\PIM\Domain\Entity\Channel\M_ProductChannelState;
use App\PIM\Domain\Repository\I_ProductChannelStateRepository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_ProductChannelState>
 */
final class DoctrineProductChannelStateRepository extends ServiceEntityRepository implements I_ProductChannelStateRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, M_ProductChannelState::class); }

    public function findOneById(int $id): ?M_ProductChannelState { return $this->find($id); }

    public function findOneByProductAndChannel(int $productId, int $channelId): ?M_ProductChannelState
    {
        return $this->createQueryBuilder('s')
            ->andWhere('IDENTITY(s.product) = :pid')
            ->andWhere('IDENTITY(s.channel) = :cid')
            ->setParameter('pid', $productId)
            ->setParameter('cid', $channelId)
            ->getQuery()->getOneOrNullResult();
    }

    public function findAllForProduct(int $productId): array
    {
        return $this->createQueryBuilder('s')
            ->leftJoin('s.channel', 'c')->addSelect('c')
            ->andWhere('IDENTITY(s.product) = :pid')
            ->setParameter('pid', $productId)
            ->orderBy('c.sortOrder', 'ASC')->addOrderBy('c.name', 'ASC')
            ->getQuery()->getResult();
    }

    public function findAllForChannel(int $channelId): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('IDENTITY(s.channel) = :cid')
            ->setParameter('cid', $channelId)
            ->getQuery()->getResult();
    }

    public function save(M_ProductChannelState $state): void
    {
        $em = $this->getEntityManager();
        $em->persist($state); $em->flush();
    }

    public function remove(M_ProductChannelState $state): void
    {
        $em = $this->getEntityManager();
        $em->remove($state); $em->flush();
    }
}