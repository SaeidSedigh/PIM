<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\CustomClass;

use App\PIM\Application\Command\CustomClass\CreateCustomClassCommand;
use App\PIM\Domain\Entity\CustomClass\M_CustomClassDefinition;
use App\PIM\Domain\Repository\I_CustomClassRepository;
use App\Domain\Workstation\Repository\I_WorkstationRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class CreateCustomClassHandler
{
    public function __construct(
        private I_CustomClassRepository $classes,
        private I_WorkstationRepository $workstations,
        private AuditRecorder $audit
    ) {}

    public function __invoke(CreateCustomClassCommand $command): int
    {
        $ws = $this->workstations->findOneById($command->workstationId)
            ?? throw new \DomainException('Workstation not found.');

        if ($this->classes->findOneByCode($command->workstationId, $command->code) !== null) {
            throw new \DomainException(sprintf('A custom class with code "%s" already exists.', $command->code));
        }

        $class = new M_CustomClassDefinition();
        $class->assignOwningWorkstation($ws);
        $class->setCode($command->code);
        $class->setName($command->name);
        $class->setDescription($command->description);

        $this->classes->save($class);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_CustomClass,
            entityId: (int) $class->getId(),
            action: E_AuditAction::Created,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        return (int) $class->getId();
    }
}