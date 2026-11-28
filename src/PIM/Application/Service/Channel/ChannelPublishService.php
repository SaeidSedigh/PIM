<?php

declare(strict_types=1);

namespace App\PIM\Application\Service\Channel;

use App\PIM\Domain\Entity\Channel\M_ProductChannelState;
use App\PIM\Domain\Enum\Channel\E_ChannelSyncStatus;
use App\PIM\Domain\Repository\I_ChannelRepository;
use App\PIM\Domain\Repository\I_ProductChannelStateRepository;
use App\PIM\Domain\Repository\I_SyncDlqRepository;
use App\PIM\Domain\Entity\Product\M_Product;
use Symfony\Component\Messenger\MessageBusInterface;
use App\PIM\Application\Service\Channel\Message\SyncProductToChannelMessage;

final readonly class ChannelPublishService
{
    public function __construct(
        private I_ChannelRepository $channels,
        private I_ProductChannelStateRepository $states,
        private I_SyncDlqRepository $dlq,
        private MessageBusInterface $bus,
    ) {}

    /**
     * Called after product workflow → PUBLISHED.
     * Creates PENDING state for each active channel that isn't already targeted.
     * Idempotent.
     *
     * @return int number of new states created
     */
    public function publishToAllActiveChannels(M_Product $product): int
    {
        $created = 0;
        foreach ($this->channels->findActiveOrdered() as $channel) {
            $existing = $this->states->findOneByProductAndChannel(
                (int) $product->getId(),
                (int) $channel->getId(),
            );

            if ($existing !== null) {
                if ($existing->getSyncStatus() !== E_ChannelSyncStatus::Pending
                    && $existing->getSyncStatus() !== E_ChannelSyncStatus::Synced) {
                    $existing->setSyncStatus(E_ChannelSyncStatus::Pending);
                    $this->states->save($existing);
                }
                $this->bus->dispatch(new SyncProductToChannelMessage(
                    (int) $product->getId(),
                    (int) $channel->getId(),
                ));
                continue;
            }

            $state = new M_ProductChannelState();
            $state->setProduct($product);
            $state->setChannel($channel);
            $state->setSyncStatus(E_ChannelSyncStatus::Pending);
            $product->addChannelState($state);
            $this->states->save($state);
            $created++;

            $this->bus->dispatch(new SyncProductToChannelMessage(
                (int) $product->getId(),
                (int) $channel->getId(),
            ));
        }
        return $created;
    }

    /**
     * Publish a single product to a single channel (manual action from the product page).
     */
    public function publishToChannel(M_Product $product, int $channelId): M_ProductChannelState
    {
        $channel = $this->channels->findOneById($channelId)
            ?? throw new \DomainException('Channel not found.');

        if (!$channel->isActive()) {
            throw new \DomainException(sprintf('Channel "%s" is inactive.', $channel->getName()));
        }
        if ($channel->getOwningWorkstation()->getId() !== $product->getOwningWorkstation()->getId()) {
            throw new \DomainException('Channel belongs to a different workstation.');
        }

        $state = $this->states->findOneByProductAndChannel(
            (int) $product->getId(),
            (int) $channel->getId(),
        ) ?? new M_ProductChannelState();
        if ($state->getId() === null) {
            $state->setProduct($product);
            $state->setChannel($channel);
            $product->addChannelState($state);
        }
        $state->setSyncStatus(E_ChannelSyncStatus::Pending);
        $this->states->save($state);

        $this->bus->dispatch(new SyncProductToChannelMessage(
            (int) $product->getId(),
            (int) $channel->getId(),
        ));

        return $state;
    }

    public function unpublishFromChannel(M_Product $product, int $channelId): void
    {
        $state = $this->states->findOneByProductAndChannel(
            (int) $product->getId(),
            $channelId,
        );
        if ($state === null) {
            throw new \DomainException('Product is not published to this channel.');
        }
        $product->removeChannelState($state);
        $this->states->remove($state);

        // Clear DLQ first
        $open = $this->dlq->findOpenForProductChannel((int) $product->getId(), $channelId);
        if ($open !== null) {
            $open->resolve();
            $this->dlq->save($open);
        }
        $product->removeChannelState($state);
        $this->states->remove($state);
    }
}