<?php

declare(strict_types=1);

namespace App\Application\User\Command;

use App\Domain\User\Enum\E_WorkstationRole;

final readonly class CreateSubUserCommand
{
    public function __construct(
        public int $headUserId,          // the acting head, resolved by the controller
        public string $username,
        public string $plainPassword,
        public E_WorkstationRole $role,
    ) {}
}