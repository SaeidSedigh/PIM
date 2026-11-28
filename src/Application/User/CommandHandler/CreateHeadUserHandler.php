<?php

declare(strict_types=1);

namespace App\Application\User\CommandHandler;

use App\Application\User\Command\CreateHeadUserCommand;
use App\Domain\User\Entity\M_User;
use App\Domain\User\Enum\E_WorkstationRole;
use App\Domain\User\Repository\I_UserRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class CreateHeadUserHandler
{
    public function __construct(
        private I_UserRepository $users,
        private UserPasswordHasherInterface $hasher,
    ) {}

    public function __invoke(CreateHeadUserCommand $command): int
    {
        if ($this->users->findOneByUsername($command->username) !== null) {
            throw new \DomainException(sprintf('Username "%s" is already taken.', $command->username));
        }

        $user = new M_User();
        $user->setUsername($command->username);
        $user->setPassword($this->hasher->hashPassword($user, $command->plainPassword));
        $user->assignWorkStation(M_User::HEAD_WORKSTATION_ID);
        $user->addRole(E_WorkstationRole::God);

        $this->users->save($user);

        return (int) $user->getId();
    }
}