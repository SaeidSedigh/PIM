<?php

declare(strict_types=1);

namespace App\Command\Sync;

use App\PIM\Domain\Entity\Channel\M_ProductChannelState;
use App\PIM\Domain\Enum\Channel\E_ChannelSyncStatus;
use App\PIM\Domain\Repository\I_SyncDlqRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:sync-status', description: 'Shows sync health: states by status, open DLQ count.')]
final class SyncStatusCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly I_SyncDlqRepository $dlq,
    ) { parent::__construct(); }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $repo = $this->em->getRepository(M_ProductChannelState::class);

        $rows = [];
        foreach (E_ChannelSyncStatus::cases() as $status) {
            $rows[] = [$status->label(), $repo->count(['syncStatus' => $status])];
        }

        $io->section('Channel state distribution');
        $io->table(['Status', 'Count'], $rows);

        $openDlq = $this->dlq->countOpen();
        $io->writeln(sprintf('Open DLQ entries: <comment>%d</comment>', $openDlq));

        return Command::SUCCESS;
    }
}