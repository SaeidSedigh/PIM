<?php

declare(strict_types=1);

namespace App\Command\Sync;

use App\PIM\Application\Service\Channel\Message\SyncProductToChannelMessage;
use App\PIM\Domain\Entity\Channel\M_ProductChannelState;
use App\PIM\Domain\Enum\Channel\E_ChannelSyncStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(name: 'app:sync-pending', description: 'Dispatches sync for all PENDING channel states.')]
final class SyncPendingCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MessageBusInterface $bus,
    ) { parent::__construct(); }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $pending = $this->em->getRepository(M_ProductChannelState::class)
            ->findBy(['syncStatus' => E_ChannelSyncStatus::Pending]);

        if ($pending === []) {
            $io->info('No pending channel states.');
            return Command::SUCCESS;
        }

        $io->writeln(sprintf('Dispatching %d sync message(s)…', count($pending)));
        foreach ($pending as $state) {
            $this->bus->dispatch(new SyncProductToChannelMessage(
                (int) $state->getProduct()->getId(),
                (int) $state->getChannel()->getId(),
            ));
            $io->writeln(sprintf('  → product %d on channel %s', $state->getProduct()->getId(), $state->getChannel()->getCode()));
        }

        $io->success('All pending states dispatched.');
        return Command::SUCCESS;
    }
}