<?php

declare(strict_types=1);

namespace App\Application\User\DTO;

final readonly class UserView
{
    public function __construct(
        public int $id,
        public string $username,
        public array $roles,             // list<string>
        public bool $isActive,
        public bool $isHead,
        public int $workStationId,
        public string $createdAt,        // ISO-8601 for the serializer
        public ?string $lastLoginAt,
    ) {}
}