<?php

declare(strict_types=1);

namespace App\Command\Sync;

use App\PIM\Application\Service\Channel\Message\SyncProductToChannelMessage;
use App\PIM\Domain\Repository\I_SyncDlqRepository;
use App\PIM\Application\Service\Channel\ProductSyncService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(name: 'app:sync-retry-dlq', description: 'Re-dispatches sync for eligible open DLQ entries.')]
final class RetryDlqCommand extends Command
{
    public function __construct(
        private readonly I_SyncDlqRepository $dlq,
        private readonly MessageBusInterface $bus,
    ) { parent::__construct(); }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $max = ProductSyncService::getMaxRetries();

        $eligible = $this->dlq->findOpenEligibleForRetry($max);
        if ($eligible === []) {
            $io->info(sprintf('No DLQ entries eligible for retry (max retries = %d).', $max));
            return Command::SUCCESS;
        }

        $io->writeln(sprintf('Re-dispatching %d DLQ entr(ies)…', count($eligible)));
        foreach ($eligible as $entry) {
            $this->bus->dispatch(new SyncProductToChannelMessage(
                (int) $entry->getProduct()->getId(),
                (int) $entry->getChannel()->getId(),
                isRetry: true,
            ));
            $io->writeln(sprintf(
                '  → product %d on channel %s (retry #%d)',
                $entry->getProduct()->getId(),
                $entry->getChannel()->getCode(),
                $entry->getRetryCount() + 1,
            ));
        }

        $io->success('Retry messages dispatched.');
        return Command::SUCCESS;
    }
}