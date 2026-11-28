<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\ApiToken;

use App\PIM\Domain\Entity\ApiToken\M_ApiToken;
use App\PIM\Domain\Repository\I_ApiTokenRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_ApiToken>
 */
final class DoctrineApiTokenRepository extends ServiceEntityRepository implements I_ApiTokenRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_ApiToken::class);
    }

    public function findOneById(int $id): ?M_ApiToken
    {
        return $this->find($id);
    }

    public function findOneByJti(string $jti): ?M_ApiToken
    {
        return $this->findOneBy(['jti' => $jti]);
    }

    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('t')
            ->orderBy('t.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function save(M_ApiToken $token): void
    {
        $em = $this->getEntityManager();
        $em->persist($token);
        $em->flush();
    }
}