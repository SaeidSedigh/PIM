<?php
namespace App\Security\Application\Query\Workstation;

final readonly class GetWorkstationQuery
{
    public function __construct(public int $workstationId) {}
}