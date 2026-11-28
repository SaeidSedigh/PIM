<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Persistence\Doctrine\Repository\CustomClass;

use App\PIM\Domain\Entity\CustomClass\M_CustomFeatureTranslation;
use App\PIM\Domain\Repository\I_CustomFeatureTranslationRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<M_CustomFeatureTranslation>
 */
final class DoctrineCustomFeatureTranslationRepository extends ServiceEntityRepository implements I_CustomFeatureTranslationRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, M_CustomFeatureTranslation::class);
    }

    public function save(M_CustomFeatureTranslation $translation): void
    {
        $em = $this->getEntityManager();
        $em->persist($translation);
        $em->flush();
    }

    public function remove(M_CustomFeatureTranslation $translation): void
    {
        $em = $this->getEntityManager();
        $em->remove($translation);
        $em->flush();
    }
}