<?php

namespace App\PIM\Application\CommandHandler\CustomClass;

use App\PIM\Application\Command\CustomClass\DeleteCustomClassCommand;
use App\PIM\Domain\Repository\I_CustomClassAttachmentRepository;
use App\PIM\Domain\Repository\I_CustomClassRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class DeleteCustomClassHandler
{
    public function __construct(
        private I_CustomClassRepository $classes,
        private I_CustomClassAttachmentRepository $attachments,
        private AuditRecorder $audit
    ) {}

    public function __invoke(DeleteCustomClassCommand $command): void
    {
        $class = $this->classes->findOneById($command->classId)
            ?? throw new \DomainException('Custom class not found.');

        $inUse = $this->attachments->countForClass((int) $class->getId());
        if ($inUse > 0) {
            throw new \DomainException(sprintf(
                'Cannot delete: class is attached to %d product(s). Detach all products first, or mark the class as deprecated.',
                $inUse,
            ));
        }
        $this->classes->remove($class);
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_CustomClass,
            entityId: $command->classId,
            action: E_AuditAction::Deleted,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
    }
}