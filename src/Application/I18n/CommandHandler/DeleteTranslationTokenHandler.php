<?php
declare(strict_types=1);

namespace App\Application\I18n\CommandHandler;

use App\Application\I18n\Command\DeleteTranslationTokenCommand;
use App\Application\I18n\Exception\TranslationBankException;
use App\Application\I18n\TranslationBankService;

final readonly class DeleteTranslationTokenHandler
{
    public function __construct(private TranslationBankService $bank) {}

    public function __invoke(DeleteTranslationTokenCommand $command): void
    {
        if ($this->bank->findToken($command->key) === null) {
            throw new TranslationBankException(sprintf(
                'Token "%s" not found.',
                $command->key,
            ));
        }
        $this->bank->deleteToken($command->key);
    }
}