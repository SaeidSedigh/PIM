<?php

namespace App\PIM\Application\CommandHandler\TradeItem;

use App\PIM\Application\Command\TradeItem\UpsertTradeItemTranslationCommand;
use App\PIM\Domain\Entity\TradeItem\M_TradeItemTranslation;
use App\PIM\Domain\Repository\I_TradeItemRepository;

use App\PIM\Domain\Enum\Audit\E_AuditAction;
use App\PIM\Domain\Entity\Audit\M_AuditLog;
use App\PIM\Application\Service\Audit\AuditRecorder;

final readonly class UpsertTradeItemTranslationHandler
{
    public function __construct(
        private I_TradeItemRepository $tradeItems,
        private AuditRecorder $audit
    ) {}

    public function __invoke(UpsertTradeItemTranslationCommand $command): void
    {
        $item = $this->tradeItems->findOneById($command->tradeItemId)
            ?? throw new \DomainException('Trade item not found.');

        $t = $item->getTranslationFor($command->language)
            ?? new M_TradeItemTranslation();
        if ($item->getTranslationFor($command->language) === null) {
            $t->setLanguage($command->language);
            $item->addTranslation($t);
        }
        $t->setTitle($command->title);
        $t->setShortDescription($command->shortDescription);
        $t->setLongDescription($command->longDescription);
        $t->setMarketingText($command->marketingText);
        $t->setWebText($command->webText);
        
        $this->audit->record(
            entityType: M_AuditLog::ENTITY_TRADE_ITEM,
            entityId: $command->tradeItemId,
            action: E_AuditAction::TradeItemTranslationAdd,
            actorUserId: $command->actorUserId,
            actorWorkstationId: $command->workstationId ?? null,
            reason: $command->reason ?? null,
        );
        $this->tradeItems->save($item);
    }
}