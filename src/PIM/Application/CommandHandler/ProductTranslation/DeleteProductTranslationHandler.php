<?php

declare(strict_types=1);

namespace App\PIM\Application\CommandHandler\ProductTranslation;

use App\PIM\Application\Command\ProductTranslation\DeleteProductTranslationCommand;
use App\PIM\Domain\Repository\I_ProductRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class DeleteProductTranslationHandler
{
    public function __construct(
        private I_ProductRepository $products,
        private AuditRecorder $audit) {}

    public function __invoke(DeleteProductTranslationCommand $command): void
    {
        $product = $this->products->findOneById($command->productId)
            ?? throw new \DomainException('Product not found.');

        $translation = $product->getTranslationFor($command->language);
        if ($translation === null) {
            throw new \DomainException('Translation not found.');
        }

        $product->removeTranslation($translation);

        $seo = $product->getSeoFor($command->language);
        if ($seo !== null) {
            $product->removeSeo($seo);
        }
        
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_PRODUCT,
            entityId: $command->productId,
            action: E_AuditAction::ProductTranslationRemove,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->products->save($product);
    }
}