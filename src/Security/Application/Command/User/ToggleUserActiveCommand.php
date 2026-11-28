<?php

declare(strict_types=1);

namespace App\Security\Application\Command\User;

final readonly class ToggleUserActiveCommand
{
    public function __construct(
        public int $userId,
        public bool $activate,          // true → enable, false → disable
    ) {}
}