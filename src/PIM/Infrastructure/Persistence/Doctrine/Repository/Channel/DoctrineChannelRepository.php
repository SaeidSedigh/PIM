<?php

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\Channel;

use App\PIM\Domain\Entity\Channel\M_Channel;
use App\PIM\Domain\Entity\Channel\M_ProductChannelState;
use App\PIM\Domain\Repository\I_ChannelRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_Channel>
 */
final class DoctrineChannelRepository extends ServiceEntityRepository implements I_ChannelRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, M_Channel::class); }

    public function findOneById(int $id): ?M_Channel { return $this->find($id); }

    public function findOneByCode(int $workstationId, string $code): ?M_Channel
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.code = :code')
            ->andWhere('IDENTITY(c.owningWorkstation) = :ws')
            ->setParameter('code', strtolower($code))
            ->setParameter('ws', $workstationId)
            ->getQuery()->getOneOrNullResult();
    }

    public function findAllOrdered(bool $onlyActive = false): array
    {
        $qb = $this->createQueryBuilder('c')
            ->orderBy('c.sortOrder', 'ASC')->addOrderBy('c.name', 'ASC');
        if ($onlyActive) {
            $qb->andWhere('c.isActive = :a')->setParameter('a', true);
        }
        return $qb->getQuery()->getResult();
    }

    public function findActiveOrdered(): array { return $this->findAllOrdered(true); }

    public function countChannelStates(int $channelId): int
    {
        return (int) $this->getEntityManager()
            ->getRepository(M_ProductChannelState::class)
            ->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->andWhere('IDENTITY(s.channel) = :cid')
            ->setParameter('cid', $channelId)
            ->getQuery()->getSingleScalarResult();
    }

    public function save(M_Channel $channel): void
    {
        $em = $this->getEntityManager();
        $em->persist($channel); $em->flush();
    }

    public function remove(M_Channel $channel): void
    {
        if ($this->countChannelStates((int) $channel->getId()) > 0) {
            throw new \DomainException(sprintf(
                'Cannot delete channel "%s": %d product(s) have channel state on it. Unpublish those products first.',
                $channel->getCode(), $this->countChannelStates((int) $channel->getId())
            ));
        }
        $em = $this->getEntityManager();
        $em->remove($channel); $em->flush();
    }
}