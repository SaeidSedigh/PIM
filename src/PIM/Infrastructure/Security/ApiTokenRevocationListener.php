<?php

declare(strict_types=1);

namespace App\PIM\Infrastructure\Security;

use App\PIM\Domain\Repository\I_ApiTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTAuthenticatedEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;

#[AsEventListener(event: 'lexik_jwt_authentication.on_jwt_authenticated', method: 'onAuthenticated')]
final readonly class ApiTokenRevocationListener
{
    public function __construct(
        private I_ApiTokenRepository $tokens,
        private EntityManagerInterface $em,
    ) {}

    public function onAuthenticated(JWTAuthenticatedEvent $event): void
    {
        $payload = $event->getPayload();
        $jti = $payload['jti'] ?? null;

        // Tokens issued by the CLI command (before this feature) don't have a jti.
        // They keep working until they expire. New tokens always have one.
        if (!is_string($jti) || $jti === '') {
            return;
        }

        $token = $this->tokens->findOneByJti($jti);
        if ($token === null) {
            // Token has a jti but is not in DB → issued before this feature or deleted
            return;
        }

        if ($token->isRevoked()) {
            throw new CustomUserMessageAuthenticationException('This API token has been revoked.');
        }

        if ($token->isExpired()) {
            throw new CustomUserMessageAuthenticationException('This API token has expired.');
        }

        // Update last_used_at (once per minute max to avoid write amplification)
        $last = $token->getLastUsedAt();
        if ($last === null || $last < new \DateTimeImmutable('-1 minute')) {
            $token->markUsed();
            $this->em->flush();
        }
    }
}