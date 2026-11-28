<?php

namespace App\Security\Application\Command\Workstation;

final readonly class RenameWorkstationCommand
{
    public function __construct(
        public int $workstationId,
        public string $name,
    ) {}
}