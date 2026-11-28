<?php

declare(strict_types=1);

namespace App\PIM\Application\Service\Channel;

use App\PIM\Domain\Entity\Channel\M_Channel;
use App\PIM\Domain\Entity\Channel\M_ProductChannelState;
use App\PIM\Domain\Entity\Product\M_Product;
use App\PIM\Domain\Entity\Sync\M_SyncDlq;
use App\PIM\Domain\Enum\Channel\E_ChannelSyncStatus;
use App\PIM\Domain\Repository\I_ProductChannelStateRepository;
use App\PIM\Domain\Repository\I_ProductRepository;
use App\PIM\Domain\Repository\I_SyncDlqRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

final readonly class ProductSyncService
{
    /** After this many failed attempts, the state is promoted to DLQ and stops auto-retrying. */
    private const MAX_RETRIES = 3;

    public function __construct(
        private I_ProductRepository $products,
        private I_ProductChannelStateRepository $states,
        private I_SyncDlqRepository $dlq,
        private ChannelAdapterRegistry $adapters,
        private ProductChannelPayloadBuilder $payloadBuilder,
        private EntityManagerInterface $em,
        private LoggerInterface $logger,
    ) {}

    /**
     * Execute one sync attempt for a (product, channel) pair.
     * - Marks state SYNCED on success
     * - Marks state FAILED on error; creates DLQ entry if retry_count >= MAX_RETRIES
     * - Idempotent: safe to call multiple times
     */
    public function syncProductToChannel(int $productId, int $channelId, bool $isRetry = false): void
    {
        $product = $this->products->findOneById($productId);
        if ($product === null) {
            $this->logger->warning('Sync skipped: product not found', ['product' => $productId]);
            return;
        }

        $state = $this->states->findOneByProductAndChannel($productId, $channelId);
        if ($state === null) {
            $this->logger->warning('Sync skipped: no channel state for product', [
                'product' => $productId, 'channel' => $channelId,
            ]);
            return;
        }

        $channel = $state->getChannel();

        if (!$channel->isActive()) {
            $state->markFailed('Channel is inactive.');
            $this->states->save($state);
            return;
        }

        try {
            $adapter = $this->adapters->getFor($channel);
        } catch (\RuntimeException $e) {
            $this->failAndRecord($product, $state, $e->getMessage(), $isRetry);
            return;
        }
        
        $payload = $this->payloadBuilder->build($product, $channel);
        #throw new \DomainException("CHANGED WORLD!!!!!!");
        try {
            $result = $adapter->sync($channel, $payload);
        } catch (\Throwable $e) {
            $this->logger->error('Adapter threw during sync', [
                'product' => $productId,
                'channel' => $channelId,
                'error' => $e->getMessage(),
            ]);
            $this->failAndRecord($product, $state, 'Adapter exception: ' . $e->getMessage(), $isRetry);
            return;
        }

        if ($result->success) {
            $state->markSynced($result->externalId);
            $this->states->save($state);

            // Resolve any open DLQ entry for this (product, channel)
            $openDlq = $this->dlq->findOpenForProductChannel($productId, $channelId);
            if ($openDlq !== null) {
                $openDlq->resolve();
                $this->dlq->save($openDlq);
            }

            $this->logger->info('Sync succeeded', [
                'product' => $productId,
                'channel' => $channelId,
                'external_id' => $result->externalId,
            ]);
            return;
        }

        // Failure path
        $this->failAndRecord($product, $state, $result->error ?? 'Unknown channel error', $isRetry);
    }

    private function failAndRecord(M_Product $product, M_ProductChannelState $state, string $error, bool $isRetry): void
    {
        $state->markFailed($error);
        $this->states->save($state);

        // Create or update DLQ entry
        $entry = $this->dlq->findOpenForProductChannel(
            (int) $product->getId(),
            (int) $state->getChannel()->getId(),
        );

        if ($entry === null) {
            $entry = new M_SyncDlq();
            $entry->setProduct($product);
            $entry->setChannel($state->getChannel());
        }

        $entry->setErrorMessage($error);
        $entry->incrementRetry();

        $this->dlq->save($entry);

        $this->logger->warning('Sync failed', [
            'product' => $product->getId(),
            'channel' => $state->getChannel()->getCode(),
            'error' => $error,
            'retry' => $entry->getRetryCount(),
            'is_retry' => $isRetry,
        ]);
    }

    /**
     * Convenience: get max retries constant (used by console command + UI).
     */
    public static function getMaxRetries(): int { return self::MAX_RETRIES; }
}