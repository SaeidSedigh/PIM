<?php

declare(strict_types=1);

namespace App\Security\Repository;

use App\Security\Entity\GodUser;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GodUser>
 */
class GodUserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GodUser::class);
    }

    public function findOneByUsername(string $username): ?GodUser
    {
        return $this->findOneBy(['username' => $username]);
    }
}