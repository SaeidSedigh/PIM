<?php

declare(strict_types=1);

namespace App\Application\User\Service;

use App\Domain\User\Entity\M_User;
use App\Domain\User\Enum\E_WorkstationRole;
use App\Domain\User\Repository\I_UserRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class UserManagementService
{
    public function __construct(
        private readonly I_UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
    ) {}

    public function createHeadUser(string $username, string $plainPassword): M_User
    {
        $user = $this->newUser($username, $plainPassword);
        $user->assignWorkStation(M_User::HEAD_WORKSTATION_ID);
        $user->addRole(E_WorkstationRole::God);

        $this->users->save($user);
        return $user;
    }

    public function createSubUser(
        M_User $head,
        string $username,
        string $plainPassword,
        E_WorkstationRole $role,
    ): M_User {
        if (!$head->isHead()) {
            throw new AccessDeniedException('Only a workstation head may create sub-users.');
        }

        $user = $this->newUser($username, $plainPassword);
        $user->assignWorkStation((int) $head->getId());
        $user->addRole($role);

        $this->users->save($user);
        return $user;
    }

    public function disable(M_User $user): void
    {
        if ($user->isHead() && $this->users->findSubUsersOf((int) $user->getId()) !== []) {
            throw new AccessDeniedException(
                'Disable the head\'s sub-users first, or reassign them.'
            );
        }
        $user->setIsActive(false);
        $this->users->save($user);
    }

    public function enable(M_User $user): void
    {
        $user->setIsActive(true);
        $this->users->save($user);
    }

    public function resetPassword(M_User $user, string $plainPassword): void
    {
        $user->setPassword($this->hasher->hashPassword($user, $plainPassword));
        $this->users->save($user);
    }

    private function newUser(string $username, string $plainPassword): M_User
    {
        if ($this->users->findOneByUsername($username) !== null) {
            throw new \DomainException(sprintf('Username "%s" is already taken.', $username));
        }

        $user = new M_User();
        $user->setUsername($username);
        $user->setPassword($this->hasher->hashPassword($user, $plainPassword));

        return $user;
    }
}