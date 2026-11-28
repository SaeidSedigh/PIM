<?php
declare(strict_types=1);

namespace App\Application\I18n\Command;

final readonly class AddLanguageCommand
{
    public function __construct(
        public string $code,
        public string $label,
        public string $dir = 'ltr',
        public string $flag = '',
        public ?int $actorUserId = null,
    ) {}
}