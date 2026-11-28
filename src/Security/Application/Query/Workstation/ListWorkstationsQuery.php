<?php 
namespace App\Security\Application\Query\Workstation;

final readonly class ListWorkstationsQuery
{
    public function __construct(
        public bool $onlyActive = false,
    ) {}
}