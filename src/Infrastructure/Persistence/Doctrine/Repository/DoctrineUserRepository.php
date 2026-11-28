<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\User\Entity\M_User;
use App\Domain\User\Repository\I_UserRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_User>
 */
final class DoctrineUserRepository extends ServiceEntityRepository implements I_UserRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_User::class);
    }

    public function findOneById(int $id): ?M_User
    {
        return $this->find($id);
    }

    public function findOneByUsername(string $username): ?M_User
    {
        return $this->findOneBy(['username' => $username]);   // fixed: was 'userName'
    }

    public function findOneByApiKeyHash(string $hash): ?M_User
    {
        return $this->findOneBy(['apiKeyHash' => $hash]);
    }

    public function findAllHeads(): array
    {
        return $this->createQueryBuilder('u')
            ->innerJoin('u.workstation', 'w')
            ->andWhere('w.headUser = u')
            ->orderBy('u.username', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findSubUsersOf(int $headId): array
    {
        $head = $this->find($headId);
        if ($head === null || $head->getWorkstation() === null) {
            return [];
        }

        return $this->createQueryBuilder('u')
            ->andWhere('u.workstation = :ws')
            ->andWhere('u.id <> :headId')
            ->setParameter('ws', $head->getWorkstation())
            ->setParameter('headId', $headId)
            ->orderBy('u.username', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('u')
            ->leftJoin('u.workstation', 'w')->addSelect('w')
            ->addOrderBy('w.id', 'ASC')
            ->addOrderBy('u.username', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function save(M_User $user): void
    {
        $em = $this->getEntityManager();
        $em->persist($user);
        $em->flush();
    }
}