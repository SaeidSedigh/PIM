<?php

declare(strict_types=1);

namespace App\Application\User\DTO;

final readonly class HeadWithSubUsersView
{
    /**
     * @param UserView[] $subUsers
     */
    public function __construct(
        public UserView $head,
        public array $subUsers,
    ) {}
}