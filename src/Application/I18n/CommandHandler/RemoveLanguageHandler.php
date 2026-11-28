<?php
declare(strict_types=1);

namespace App\Application\I18n\CommandHandler;

use App\Application\I18n\Command\RemoveLanguageCommand;
use App\Application\I18n\TranslationBankService;

final readonly class RemoveLanguageHandler
{
    public function __construct(private TranslationBankService $bank) {}

    public function __invoke(RemoveLanguageCommand $command): void
    {
        $this->bank->removeLanguage($command->code);
    }
}