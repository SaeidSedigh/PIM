<?php
declare(strict_types=1);

namespace App\Application\I18n\DTO;

final readonly class LanguageView
{
    public function __construct(
        public string $code,
        public string $label,
        public string $dir,
        public string $flag,
    ) {}

    /** @param array{label: string, dir: string, flag: string} $raw */
    public static function fromArray(string $code, array $raw): self
    {
        return new self(
            code: $code,
            label: (string) ($raw['label'] ?? $code),
            dir: ($raw['dir'] ?? 'ltr') === 'rtl' ? 'rtl' : 'ltr',
            flag: (string) ($raw['flag'] ?? ''),
        );
    }

    public function isRtl(): bool
    {
        return $this->dir === 'rtl';
    }
}