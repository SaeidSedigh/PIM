<?php

namespace App\PIM\Application\CommandHandler\CustomClass;

use App\PIM\Application\Command\CustomClass\UpdateCustomClassCommand;
use App\PIM\Domain\Repository\I_CustomClassRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class UpdateCustomClassHandler
{
    public function __construct(
        private I_CustomClassRepository $classes,
        private AuditRecorder $audit
    ) {}

    public function __invoke(UpdateCustomClassCommand $command): void
    {
        $class = $this->classes->findOneById($command->classId)
            ?? throw new \DomainException('Custom class not found.');

        $class->setName($command->name);
        $class->setDescription($command->description);
        $class->setIsDeprecated($command->isDeprecated);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_CustomClass,
            entityId: (int) $class->getId(),
            action: E_AuditAction::Updated,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->classes->save($class);
    }
}