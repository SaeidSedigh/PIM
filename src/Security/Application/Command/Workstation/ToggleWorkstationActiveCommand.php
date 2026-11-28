<?php 

namespace App\Security\Application\Command\Workstation;

final readonly class ToggleWorkstationActiveCommand
{
    public function __construct(
        public int $workstationId,
        public bool $activate,
    ) {}
}
