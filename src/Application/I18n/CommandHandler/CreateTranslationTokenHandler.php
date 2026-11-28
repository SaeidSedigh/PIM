<?php
declare(strict_types=1);

namespace App\Application\I18n\CommandHandler;

use App\Application\I18n\Command\CreateTranslationTokenCommand;
use App\Application\I18n\Exception\TranslationBankException;
use App\Application\I18n\TranslationBankService;

final readonly class CreateTranslationTokenHandler
{
    public function __construct(private TranslationBankService $bank) {}

    public function __invoke(CreateTranslationTokenCommand $command): void
    {
        if ($this->bank->hasToken($command->key)) {
            throw new TranslationBankException(sprintf(
                'Token "%s" already exists.',
                $command->key,
            ));
        }

        $this->bank->upsertToken($command->key, $command->translations);
    }
}