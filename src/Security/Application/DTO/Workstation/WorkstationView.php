<?php

declare(strict_types=1);

namespace App\Security\Application\DTO\Workstation;

final readonly class WorkstationView
{
    public function __construct(
        public int $id,
        public string $name,
        public ?int $parentId,
        public bool $isActive,
        public ?WorkstationMemberView $head,    // null during transient creation
        public int $memberCount,
        public string $createdAt,               // ISO-8601
    ) {}
}