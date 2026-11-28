<?php
declare(strict_types=1);

namespace App\Command;

use App\Application\I18n\TranslationBankService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:sync', description: 'Regenerate per-locale JSON files from the master .langbank.')]
final class SyncTranslationsCommand extends Command
{
    public function __construct(private readonly TranslationBankService $bank)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $this->bank->syncNow();
        $io->success('Per-locale translation files regenerated.');
        return Command::SUCCESS;
    }
}