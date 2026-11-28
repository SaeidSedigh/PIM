<?php 

namespace App\Security\Application\Command\Workstation;

final readonly class CreateWorkstationCommand
{
    public function __construct(
        public string $name,
        public ?int $parentId = null,
    ) {}
}