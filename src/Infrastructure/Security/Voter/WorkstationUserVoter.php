<?php

declare(strict_types=1);

namespace App\Infrastructure\Security\Voter;

use App\Domain\User\Entity\M_User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class WorkstationUserVoter extends Voter
{
    public const CREATE = 'WORKSTATION_USER_CREATE';
    public const VIEW   = 'WORKSTATION_USER_VIEW';
    public const MANAGE = 'WORKSTATION_USER_MANAGE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::CREATE, self::VIEW, self::MANAGE], true);
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null,
    ): bool {
        $user = $token->getUser();
        if (!$user instanceof M_User) {
            return false;
        }

        if (!$user->isActive()) {
            return false;
        }

        return match ($attribute) {
            // A head may view or create users inside their own workstation.
            self::CREATE, self::VIEW => $user->isHead(),

            // A head may manage a sub-user only when:
            //   - they are themselves a head
            //   - the subject is not themselves
            //   - both users belong to the same workstation
            self::MANAGE => $user->isHead()
                && $subject instanceof M_User
                && $subject->getId() !== $user->getId()
                && $subject->getWorkStationId() !== null
                && $subject->getWorkStationId() === $user->getWorkStationId(),

            default => false,
        };
    }
}