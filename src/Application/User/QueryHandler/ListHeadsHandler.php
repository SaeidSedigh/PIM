<?php

declare(strict_types=1);

namespace App\Application\User\QueryHandler;

use App\Application\User\DTO\HeadWithSubUsersView;
use App\Application\User\DTO\UserView;
use App\Application\User\Query\ListHeadsQuery;
use App\Domain\User\Entity\M_User;
use App\Domain\User\Repository\I_UserRepository;

final readonly class ListHeadsHandler
{
    public function __construct(private I_UserRepository $users) {}

    /**
     * @return HeadWithSubUsersView[]
     */
    public function __invoke(ListHeadsQuery $query): array
    {
        $heads = $this->users->findAllHeads();
        $out = [];
        foreach ($heads as $head) {
            $subs = $this->users->findSubUsersOf((int) $head->getId());
            $out[] = new HeadWithSubUsersView(
                self::toView($head),
                array_map(self::toView(...), $subs),
            );
        }
        return $out;
    }

    private static function toView(M_User $u): UserView
    {
        return new UserView(
            id: (int) $u->getId(),
            username: $u->getUsername(),
            roles: $u->getRoles(),
            isActive: $u->isActive(),
            isHead: $u->isHead(),
            workStationId: $u->getWorkStationId(),
            createdAt: $u->getCreatedAt()->format(\DATE_ATOM),
            lastLoginAt: $u->getLastLoginAt()?->format(\DATE_ATOM),
        );
    }
}