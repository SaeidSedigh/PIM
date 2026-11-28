<?php
declare(strict_types=1);

namespace App\Application\I18n\CommandHandler;

use App\Application\I18n\Command\UpdateTranslationTokenCommand;
use App\Application\I18n\Exception\TranslationBankException;
use App\Application\I18n\TranslationBankService;

final readonly class UpdateTranslationTokenHandler
{
    public function __construct(private TranslationBankService $bank) {}

    public function __invoke(UpdateTranslationTokenCommand $command): void
    {
        if ($this->bank->findToken($command->originalKey) === null) {
            throw new TranslationBankException(sprintf(
                'Token "%s" not found.',
                $command->originalKey,
            ));
        }

        // Rename: delete old, then insert new — but only if the new key
        // doesn't collide with a different existing token.
        if ($command->originalKey !== $command->key) {
            if ($this->bank->hasToken($command->key)) {
                throw new TranslationBankException(sprintf(
                    'Token "%s" already exists.',
                    $command->key,
                ));
            }
            $this->bank->deleteToken($command->originalKey);
        }

        $this->bank->upsertToken($command->key, $command->translations);
    }
}