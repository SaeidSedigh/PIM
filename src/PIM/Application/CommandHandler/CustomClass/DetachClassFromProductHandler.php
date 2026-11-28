<?php

namespace App\PIM\Application\CommandHandler\CustomClass;

use App\PIM\Application\Command\CustomClass\DetachClassFromProductCommand;
use App\PIM\Domain\Repository\I_CustomClassAttachmentRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class DetachClassFromProductHandler
{
    public function __construct(
        private I_CustomClassAttachmentRepository $attachments,
        private AuditRecorder $audit) {}

    public function __invoke(DetachClassFromProductCommand $command): void
    {
        $attachment = $this->attachments->findOneById($command->attachmentId)
            ?? throw new \DomainException('Attachment not found.');

        // CASCADE removes custom_feature_values rows.
        if ($attachment->getProduct() !== null) {
            $attachment->getProduct()->removeCustomClassAttachment($attachment);
        }
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_PRODUCT,
            entityId: (int) $attachment->getProduct()->getId(),
            action: E_AuditAction::CustomClassDettached,
            changedFields : ["CustomClassId"=>(int) $attachment->getId()],
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->attachments->remove($attachment);
    }
}