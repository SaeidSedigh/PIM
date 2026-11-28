<?php

declare(strict_types=1);

namespace App\Security\Infrastructure\Voter;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use App\Security\Entity\GodUser;

class GodVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return true;   // never abstains
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        // If the user is not logged in, deny access
        if (!$user instanceof GodUser) {
            return false;
        }
        /** @var Article $article */
        $article = $subject;
        if($article=='ROLE_GOD'){
            return true;
        }
        return false;
        #return in_array('ROLE_GOD', $token->getUser()?->getRoles() ?? [], true);
    }
}