<?php
declare(strict_types=1);

namespace App\Application\I18n\Command;

final readonly class DeleteTranslationTokenCommand
{
    public function __construct(
        public string $key,
        public ?int $actorUserId = null,
    ) {}
}