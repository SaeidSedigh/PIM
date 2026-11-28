<?php
declare(strict_types=1);

namespace App\Application\I18n\Command;

final readonly class CreateTranslationTokenCommand
{
    /** @param array<string, string> $translations */
    public function __construct(
        public string $key,
        public array $translations,
        public ?int $actorUserId = null,
    ) {}
}