<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Listener;

use App\Domain\User\Entity\M_User;
use App\Infrastructure\Persistence\Doctrine\Filter\WorkstationFilter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::REQUEST, priority: 4)]
final class WorkstationFilterListener
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Security $security,
    ) {}

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $filters = $this->em->getFilters();
        if (!$filters->has('workstation')) {
            return;
        }

        $filters->enable('workstation');

        /** @var WorkstationFilter $filter */
        $filter = $filters->getFilter('workstation');

        // $wsId is guaranteed int by the return type — no var_export anywhere.
        $filter->setWsId($this->resolveWsId());
    }

    private function resolveWsId(): int
    {
        $user = $this->security->getUser();
        if ($user === null) {
            return WorkstationFilter::DENY;
        }

        if (in_array('ROLE_GOD', $user->getRoles(), true)) {
            return WorkstationFilter::GOD;
        }

        if ($user instanceof M_User) {
            $wsId = $user->getWorkStationId();
            if (is_int($wsId) && $wsId > 0) {
                return $wsId;
            }
        }

        return WorkstationFilter::DENY;
    }
}