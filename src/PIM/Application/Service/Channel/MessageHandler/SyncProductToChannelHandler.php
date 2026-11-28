<?php

declare(strict_types=1);

namespace App\PIM\Application\Service\Channel\MessageHandler;

use App\PIM\Application\Service\Channel\Message\SyncProductToChannelMessage;
use App\PIM\Application\Service\Channel\ProductSyncService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class SyncProductToChannelHandler
{
    public function __construct(private ProductSyncService $syncService) {}

    public function __invoke(SyncProductToChannelMessage $message): void
    {
        $this->syncService->syncProductToChannel(
            $message->productId,
            $message->channelId,
            $message->isRetry,
        );
    }
}