<?php

declare(strict_types=1);

namespace App\Application\User\CommandHandler;

use App\Application\User\Command\ToggleUserActiveCommand;
use App\Domain\User\Repository\I_UserRepository;

final readonly class ToggleUserActiveHandler
{
    public function __construct(private I_UserRepository $users) {}

    public function __invoke(ToggleUserActiveCommand $command): void
    {
        $user = $this->users->findOneById($command->userId);
        if ($user === null) {
            throw new \DomainException(sprintf('User %d not found.', $command->userId));
        }

        if (!$command->activate && $user->isHead()) {
            $subs = $this->users->findSubUsersOf((int) $user->getId());
            if ($subs !== []) {
                throw new \DomainException('Disable the head\'s sub-users first, or reassign them.');
            }
        }

        $user->setIsActive($command->activate);
        $this->users->save($user);
    }
}