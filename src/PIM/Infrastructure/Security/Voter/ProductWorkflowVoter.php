<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Security\Voter;

use App\PIM\Domain\Entity\Product\M_Product;
use App\Domain\User\Entity\M_User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class ProductWorkflowVoter extends Voter
{
    public const SUBMIT    = 'PRODUCT_SUBMIT';
    public const APPROVE   = 'PRODUCT_APPROVE';
    public const REJECT    = 'PRODUCT_REJECT';
    public const PUBLISH   = 'PRODUCT_PUBLISH';
    public const UNPUBLISH = 'PRODUCT_UNPUBLISH';
    public const ARCHIVE   = 'PRODUCT_ARCHIVE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [
            self::SUBMIT, self::APPROVE, self::REJECT,
            self::PUBLISH, self::UNPUBLISH, self::ARCHIVE,
        ], true) && $subject instanceof M_Product;
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null,
    ): bool {
        $user = $token->getUser();
        if (!$user instanceof M_User || !$user->isActive()) {
            return false;
        }

        /** @var M_Product $subject */
        if ($subject->getOwningWorkstation()->getId() !== $user->getWorkStationId()) {
            return false;
        }

        return match ($attribute) {
            self::SUBMIT => true,                 // any active workstation member
            self::APPROVE,
            self::REJECT,
            self::PUBLISH,
            self::UNPUBLISH,
            self::ARCHIVE => $user->isHead(),     // head of the workstation only
            default => false,
        };
    }
}