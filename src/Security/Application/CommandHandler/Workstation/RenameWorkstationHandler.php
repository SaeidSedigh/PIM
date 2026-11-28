<?php
namespace App\Security\Application\CommandHandler\Workstation;

use App\Domain\Workstation\Repository\I_WorkstationRepository;
use App\Secuity\Application\Command\Workstation\RenameWorkstationCommand;
final readonly class RenameWorkstationHandler
{
    public function __construct(private I_WorkstationRepository $workstations) {}

    public function __invoke(RenameWorkstationCommand $command): void
    {
        $ws = $this->workstations->findOneById($command->workstationId)
            ?? throw new \DomainException(sprintf('Workstation %d not found.', $command->workstationId));

        $ws->rename($command->name);
        $this->workstations->save($ws);
    }
}