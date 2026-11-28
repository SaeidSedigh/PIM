<?php

declare(strict_types=1);

namespace App\PIM\Application\Command\Etim;

use App\PIM\Domain\Enum\Etim\E_EtimClassType;

final readonly class AttachEtimClassCommand
{
    public function __construct(
        public int $productId,
        public string $classCode,
        public E_EtimClassType $classType,
        public string $release,
        public int $classVersion,
        public string $groupCode,
        public string $classDescription,
        public string $groupDescription = '',
        // audit:
        public ?int $actorUserId = null,
        public ?string $reason = null,
    ) {}
}