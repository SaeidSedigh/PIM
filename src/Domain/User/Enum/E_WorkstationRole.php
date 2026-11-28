<?php

declare(strict_types=1);

namespace App\Domain\User\Enum;

enum E_WorkstationRole: string
{
    case God      = 'Workstation_GodRole';
    case PimAdmin = 'Workstation_PIM_AdminRole';
    // more cases to be added

    /** @return list<string> */
    public static function all(): array
    {
        return array_map(fn(self $r) => $r->value, self::cases());
    }
}