<?php

declare(strict_types=1);

namespace App\Security\Application\CommandHandler\User;

use App\Secuity\Application\Command\Workstation\CreateHeadUserCommand;
use App\Domain\User\Entity\M_User;
use App\Domain\User\Enum\E_WorkstationRole;
use App\Domain\User\Repository\I_UserRepository;
use App\Domain\Workstation\Entity\M_Workstation;
use App\Domain\Workstation\Repository\I_WorkstationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class CreateHeadUserHandler
{
    public function __construct(
        private I_UserRepository $users,
        private I_WorkstationRepository $workstations,
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher,
    ) {}

    /**
     * @return array{userId:int, workstationId:int}
     */
    public function __invoke(CreateHeadUserCommand $command): array
    {
        if ($this->users->findOneByUsername($command->username) !== null) {
            throw new \DomainException(sprintf('Username "%s" is already taken.', $command->username));
        }

        $conn = $this->em->getConnection();
        $conn->beginTransaction();

        try {
            // 1. Create user with no workstation yet
            $user = new M_User();
            $user->setUsername($command->username);
            $user->setPassword($this->hasher->hashPassword($user, $command->plainPassword));
            $user->addRole(E_WorkstationRole::God);
            $this->em->persist($user);
            $this->em->flush();

            // 2. Create workstation and set head
            $workstation = new M_Workstation();
            $workstation->rename($command->workstationName);
            $workstation->assignHead($user);
            $this->em->persist($workstation);
            $this->em->flush();

            // 3. Bind user to workstation
            $user->assignWorkstation($workstation);
            $this->em->flush();

            $conn->commit();

            return ['userId' => (int) $user->getId(), 'workstationId' => (int) $workstation->getId()];
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }
    }
}