<?php
namespace App\Security\Application\CommandHandler\Workstation;

use App\Secuity\Application\Command\Workstation\CreateWorkstationCommand;
use App\Domain\Workstation\Entity\M_Workstation;
use App\Domain\Workstation\Repository\I_WorkstationRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class CreateWorkstationHandler
{
    public function __construct(
        private I_WorkstationRepository $workstations
    ) {}

    public function __invoke(CreateWorkstationCommand $command): int
    {
        $workstation = new M_Workstation();
        $workstation->rename($command->name);

        if ($command->parentId !== null) {
            $parent = $this->workstations->findOneById($command->parentId);
            if ($parent === null) {
                throw new \DomainException(sprintf('Parent workstation %d not found.', $command->parentId));
            }
            $workstation->setParent($parent);
        }

        $this->em->persist($workstation);
        $this->em->flush();

        return (int) $workstation->getId();
    }
}