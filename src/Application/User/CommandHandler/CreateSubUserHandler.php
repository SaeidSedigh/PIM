<?php

declare(strict_types=1);

namespace App\Application\User\CommandHandler;

use App\Application\User\Command\CreateSubUserCommand;
use App\Domain\User\Entity\M_User;
use App\Domain\User\Repository\I_UserRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final readonly class CreateSubUserHandler
{
    public function __construct(
        private I_UserRepository $users,
        private UserPasswordHasherInterface $hasher,
    ) {}

    public function __invoke(CreateSubUserCommand $command): int
    {
        $head = $this->users->findOneById($command->headUserId);
        if ($head === null || !$head->isHead() || !$head->isActive()) {
            throw new AccessDeniedException('Only an active workstation head may create sub-users.');
        }

        if ($this->users->findOneByUsername($command->username) !== null) {
            throw new \DomainException(sprintf('Username "%s" is already taken.', $command->username));
        }

        $user = new M_User();
        $user->setUsername($command->username);
        $user->setPassword($this->hasher->hashPassword($user, $command->plainPassword));
        $user->assignWorkStation((int) $head->getId());
        $user->addRole($command->role);

        $this->users->save($user);

        return (int) $user->getId();
    }
}