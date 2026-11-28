<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\CustomClass;

use App\PIM\Domain\Entity\CustomClass\M_CustomValueTranslation;
use App\PIM\Domain\Repository\I_CustomValueTranslationRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_CustomValueTranslation>
 */
final class DoctrineCustomValueTranslationRepository extends ServiceEntityRepository implements I_CustomValueTranslationRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_CustomValueTranslation::class);
    }

    public function save(M_CustomValueTranslation $translation): void
    {
        $em = $this->getEntityManager();
        $em->persist($translation);
        $em->flush();
    }

    public function remove(M_CustomValueTranslation $translation): void
    {
        $em = $this->getEntityManager();
        $em->remove($translation);
        $em->flush();
    }
}