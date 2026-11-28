<?php

declare(strict_types=1);

namespace App\Security\Application\DTO\Workstation;

final readonly class WorkstationDetailView
{
    /**
     * @param WorkstationMemberView[] $members
     */
    public function __construct(
        public WorkstationView $workstation,
        public array $members,
    ) {}
}