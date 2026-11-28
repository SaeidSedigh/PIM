<?php
namespace App\Security\Application\CommandHandler\Workstation;

use App\Domain\Workstation\Repository\I_WorkstationRepository;
use App\Secuity\Application\Command\Workstation\ToggleWorkstationActiveCommand;

final readonly class ToggleWorkstationActiveHandler
{
    public function __construct(private I_WorkstationRepository $workstations) {}

    public function __invoke(ToggleWorkstationActiveCommand $command): void
    {
        $ws = $this->workstations->findOneById($command->workstationId)
            ?? throw new \DomainException('Workstation not found.');

        $command->activate ? $ws->activate() : $ws->deactivate();
        $this->workstations->save($ws);
    }
}
