<?php

declare(strict_types=1);

namespace App\Security\Entity;

use App\Security\Repository\GodUserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: GodUserRepository::class)]
#[ORM\Table(name: 'god_user')]
class GodUser implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private string $username = '';

    #[ORM\Column]
    private string $password = '';

    public function getId(): ?int { return $this->id; }

    public function getUsername(): string { return $this->username; }
    public function setUsername(string $u): self { $this->username = $u; return $this; }

    public function getPassword(): string { return $this->password; }
    public function setPassword(string $p): self { $this->password = $p; return $this; }

    public function getUserIdentifier(): string { return $this->username; }

    /**
     * The system God always carries ROLE_GOD. It is never stored in the DB
     * so it cannot be tampered with via the domain layer.
     */
    public function getRoles(): array { return ['ROLE_GOD']; }

    public function eraseCredentials(): void {}
}