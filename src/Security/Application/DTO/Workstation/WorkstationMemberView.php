<?php

declare(strict_types=1);

namespace App\Security\Application\DTO\Workstation;

final readonly class WorkstationMemberView
{
    public function __construct(
        public int $id,
        public string $username,
        public array $roles,
        public bool $isActive,
        public bool $isHead,
        public string $createdAt,
        public ?string $lastLoginAt,
    ) {}
}