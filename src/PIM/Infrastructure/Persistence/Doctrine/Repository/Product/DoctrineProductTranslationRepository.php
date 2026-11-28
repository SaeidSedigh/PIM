<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\Product;

use App\PIM\Domain\Entity\Product\M_ProductTranslation;
use App\PIM\Domain\Repository\I_ProductTranslationRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_ProductTranslation>
 */
final class DoctrineProductTranslationRepository extends ServiceEntityRepository implements I_ProductTranslationRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_ProductTranslation::class);
    }

    public function save(M_ProductTranslation $translation): void
    {
        $em = $this->getEntityManager();
        $em->persist($translation);
        $em->flush();
    }

    public function remove(M_ProductTranslation $translation): void
    {
        $em = $this->getEntityManager();
        $em->remove($translation);
        $em->flush();
    }
}