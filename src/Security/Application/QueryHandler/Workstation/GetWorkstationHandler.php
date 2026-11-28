<?php
namespace App\Security\Application\QueryHandler\Workstation;

use App\Domain\Workstation\Repository\I_WorkstationRepository;
use App\Security\Application\Query\Workstation\GetWorkstationQuery;
use App\Security\Application\DTO\Workstation\WorkstationView;
use App\Security\Application\DTO\Workstation\WorkstationMemberView;
use App\Security\Application\DTO\Workstation\WorkstationDetailView;

final readonly class GetWorkstationHandler
{
    public function __construct(private I_WorkstationRepository $workstations) {}

    public function __invoke(GetWorkstationQuery $query): WorkstationDetailView
    {
        $ws = $this->workstations->findOneById($query->workstationId)
            ?? throw new \DomainException('Workstation not found.');
        $ws_members = $ws->getMembers();
        $head = $ws->getHeadUser();
        $view = new WorkstationView(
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
            memberCount: count($ws_members),
            createdAt: $ws->getCreatedAt()->format(\DATE_ATOM),
        );

        $members = [];
        foreach ($ws_members as $m) {
            $members[] = new WorkstationMemberView(
                id: (int) $m->getId(),
                username: $m->getUsername(),
                roles: $m->getRoles(),
                isActive: $m->isActive(),
                isHead: $ws->isHead($m),
                createdAt: $m->getCreatedAt()->format(\DATE_ATOM),
                lastLoginAt: $m->getLastLoginAt()?->format(\DATE_ATOM),
            );
        }

        return new WorkstationDetailView($view, $members);
    }
}