<?php
namespace App\Security\Application\CommandHandler\Workstation;

use App\Domain\Workstation\Repository\I_WorkstationRepository;
use App\Domain\Workstation\Repository\I_UserRepository;
use App\Secuity\Application\Command\Workstation\AssignHeadCommand;

final readonly class AssignHeadHandler
{
    public function __construct(
        private I_WorkstationRepository $workstations,
        private I_UserRepository $users,
    ) {}

    public function __invoke(AssignHeadCommand $command): void
    {
        $ws = $this->workstations->findOneById($command->workstationId)
            ?? throw new \DomainException('Workstation not found.');
        $user = $this->users->findOneById($command->userId)
            ?? throw new \DomainException('User not found.');

        if ($user->getWorkstation() !== null && $user->getWorkstation()->getId() !== $ws->getId()) {
            throw new \DomainException('User already belongs to another workstation.');
        }

        $ws->assignHead($user);
        $user->assignWorkstation($ws);

        $this->workstations->save($ws);
    }
}