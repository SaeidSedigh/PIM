<?php
declare(strict_types=1);

namespace App\Application\I18n\CommandHandler;

use App\Application\I18n\Command\AddLanguageCommand;
use App\Application\I18n\TranslationBankService;

final readonly class AddLanguageHandler
{
    public function __construct(private TranslationBankService $bank) {}

    public function __invoke(AddLanguageCommand $command): void
    {
        $this->bank->addLanguage(
            $command->code,
            $command->label,
            $command->dir,
            $command->flag,
        );
    }
}