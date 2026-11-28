<?php

declare(strict_types=1);

namespace App\PIM\Application\DTO\CustomClass;

final readonly class CustomClassView
{
    public function __construct(
        public int $id,
        public int $workstationId,
        public string $code,
        public string $name,
        public ?string $description,
        public bool $isDeprecated,
        public int $featureCount,
        public int $attachmentCount,
        public string $createdAt,
    ) {}
}