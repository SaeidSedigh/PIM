<?php

declare(strict_types=1);

namespace App\Security\Application\Command\Workstation;

final readonly class CreateHeadUserCommand
{
    public function __construct(
        public string $username,
        public string $plainPassword,
        public string $workstationName,
    ) {}
}