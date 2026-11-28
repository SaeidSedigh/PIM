<?php

declare(strict_types=1);

namespace App\Controller\Debug;

use App\Domain\Demo\Entity\DemoItem;
use App\Domain\User\Entity\M_User;
use App\Infrastructure\Persistence\Doctrine\Filter\WorkstationFilter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * TEMPORARY — delete after verifying the multi-tenancy filter.
 */
final class FilterDebugController extends AbstractController
{
    #[Route('/system/debug/filter-state', name: 'debug_filter_state', methods: ['GET'])]
    public function state(EntityManagerInterface $em, Security $security): JsonResponse
    {
        return $this->doState($em, $security);
    }

    #[Route('/system/debug/items', name: 'debug_items', methods: ['GET'])]
    public function items(EntityManagerInterface $em): JsonResponse
    {
        return $this->doItems($em);
    }

    #[Route('/system/god/debug/filter-state', name: 'god_debug_filter_state', methods: ['GET'])]
    public function godState(EntityManagerInterface $em, Security $security): JsonResponse
    {
        return $this->doState($em, $security);
    }

    #[Route('/system/god/debug/items', name: 'god_debug_items', methods: ['GET'])]
    public function godItems(EntityManagerInterface $em): JsonResponse
    {
        return $this->doItems($em);
    }

    private function doState(EntityManagerInterface $em, Security $security): JsonResponse
    {
        $filters = $em->getFilters();
        $hasFilter = $filters->has('workstation');

        /** @var WorkstationFilter|null $filter */
        $filter = $hasFilter ? $filters->getFilter('workstation') : null;

        $user = $security->getUser();

        return $this->json([
            'user'              => $user?->getUserIdentifier(),
            'user_class'        => $user !== null ? $user::class : null,
            'roles'             => $user?->getRoles() ?? [],
            'firewall'          => $this->getFirewallName($security),
            'filter_registered' => $hasFilter,
            'filter_enabled'    => $hasFilter && $filters->isEnabled('workstation'),
            'ws_id'             => $filter?->getWsId(),
            'raw_ws_id'         => $this->readRawWsId($user),
        ]);
    }

    private function doItems(EntityManagerInterface $em): JsonResponse
    {
        $rows = $em->getRepository(DemoItem::class)->findAll();

        return $this->json(array_map(
            static fn (DemoItem $r): array => [
                'id'    => $r->getId(),
                'label' => $r->getLabel(),
                'ws'    => $r->getOwningWorkstation()?->getId(),
            ],
            $rows,
        ));
    }

    private function readRawWsId(?UserInterface $user): ?int
    {
        return $user instanceof M_User
            ? $user->getWorkStationId()
            : null;
    }

    private function getFirewallName(Security $security): ?string
    {
        $token = $security->getToken();
        if ($token === null || !method_exists($token, 'getFirewallName')) {
            return null;
        }
        $name = $token->getFirewallName();
        return $name;
    }
}