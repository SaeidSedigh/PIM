<?php
declare(strict_types=1);

namespace App\Application\I18n\Command;

final readonly class RemoveLanguageCommand
{
    public function __construct(
        public string $code,
        public ?int $actorUserId = null,
    ) {}
}