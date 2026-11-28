<?php
namespace App\Security\Application\QueryHandler\Workstation;

use App\Domain\Workstation\Entity\M_Workstation;
use App\Security\Application\Query\Workstation\ListWorkstationsQuery;
use App\Security\Application\DTO\Workstation\WorkstationView;
use App\Security\Application\DTO\Workstation\WorkstationMemberView;

final readonly class ListWorkstationsHandler
{
    public function __construct(private I_WorkstationRepository $workstations) {}

    /** @return WorkstationView[] */
    public function __invoke(ListWorkstationsQuery $query): array
    {
        $items = $query->onlyActive
            ? $this->workstations->findAllActive()
            : $this->workstations->findAllOrdered();

        return array_map([$this, 'toView'], $items);
    }

    private function toView(M_Workstation $ws): WorkstationView
    {
        $head = $ws->getHeadUser();
        return new WorkstationView(
            id: (int) $ws->getId(),
            name: $ws->getName(),
            parentId: $ws->getParent()?->getId(),
            isActive: $ws->isActive(),
            head: $head ? new WorkstationMemberView(
                id: (int) $head->getId(),
                username: $head->getUsername(),
                roles: $head->getRoles(),
                isActive: $head->isActive(),
                isHead: true,
                createdAt: $head->getCreatedAt()->format(\DATE_ATOM),
                lastLoginAt: $head->getLastLoginAt()?->format(\DATE_ATOM),
            ) : null,
            memberCount: count($ws->getMembers()),   // lazy-loaded; fine for <= 100s
            createdAt: $ws->getCreatedAt()->format(\DATE_ATOM),
        );
    }
}