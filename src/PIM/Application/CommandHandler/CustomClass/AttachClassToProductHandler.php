<?php
namespace App\PIM\Application\CommandHandler\CustomClass;

use App\PIM\Application\Command\CustomClass\AttachClassToProductCommand;
use App\PIM\Domain\Entity\CustomClass\M_CustomClassAttachment;
use App\PIM\Domain\Repository\I_CustomClassAttachmentRepository;
use App\PIM\Domain\Repository\I_CustomClassRepository;
use App\PIM\Domain\Repository\I_ProductRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class AttachClassToProductHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private I_CustomClassRepository $classes,
        private I_CustomClassAttachmentRepository $attachments,
        private AuditRecorder $audit
    ) {}

    public function __invoke(AttachClassToProductCommand $command): int
    {
        $product = $this->products->findOneById($command->productId)
            ?? throw new \DomainException('Product not found.');

        $class = $this->classes->findOneById($command->classId)
            ?? throw new \DomainException('Custom class not found.');

        if ($class->isDeprecated()) {
            throw new \DomainException('Cannot attach a deprecated class to a product.');
        }

        if ($this->attachments->findOneForProductAndClass($command->productId, $command->classId) !== null) {
            throw new \DomainException('This class is already attached to the product.');
        }

        $attachment = new M_CustomClassAttachment();
        $attachment->setCustomClass($class);
        $attachment->setProduct($product);

        $product->addCustomClassAttachment($attachment);
        $this->attachments->save($attachment);

        $this->audit->record(
            entityType: M_AuditLog::ENTITY_PRODUCT,
            entityId: (int) $product->getId(),
            action: E_AuditAction::CustomClassAttached,
            changedFields : ["CustomClassId"=>(int) $attachment->getId()],
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        return (int) $attachment->getId();
    }
}