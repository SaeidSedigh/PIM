<?php

declare(strict_types=1);

namespace App\PIM\Application\Service\Channel\Adapter;

use App\PIM\Application\Service\Channel\ChannelSyncResult;
use App\PIM\Domain\Entity\Channel\M_Channel;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('pim.channel_adapter')]
final readonly class StubChannelAdapter implements I_ChannelAdapter
{
    public function __construct(private LoggerInterface $logger) {}

    public function supports(M_Channel $channel): bool
    {
        return true;   // handles all channels in MVP
    }

    public function sync(M_Channel $channel, array $payload): ChannelSyncResult
    {
        $this->logger->info('Stub adapter sync', [
            'channel' => $channel->getCode(),
            'product' => $payload['code'] ?? '?',
            'payload_size' => strlen(json_encode($payload)),
        ]);

        // Deterministic failure injection — makes DLQ testable without mocking
        $code = $payload['code'] ?? '';

        // Simulate failure for products with a specific pattern
        if (str_contains($code, 'FAIL')) {
            return ChannelSyncResult::failure('Simulated channel rejection: product code contains FAIL');
        }

        // Simulate marketplace rejecting products without a GTIN
        if ($channel->getCode() === 'amazon-de' && empty($payload['gtin'])) {
            return ChannelSyncResult::failure('Amazon requires a GTIN on every product.');
        }

        // Simulate a slow channel
        usleep(50_000);  // 50ms

        // Success — generate a fake external ID like Amazon's ASIN
        $externalId = strtoupper(substr(hash('sha256', $channel->getCode() . $code), 0, 10));

        return ChannelSyncResult::success($externalId);
    }
}