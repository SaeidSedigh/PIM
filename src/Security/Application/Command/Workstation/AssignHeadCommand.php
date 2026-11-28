<?php 

namespace App\Security\Application\Command\Workstation;

final readonly class AssignHeadCommand
{
    public function __construct(
        public int $workstationId,
        public int $userId,
    ) {}
}