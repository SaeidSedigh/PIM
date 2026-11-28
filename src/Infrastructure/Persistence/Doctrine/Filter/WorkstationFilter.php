<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Filter;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

final class WorkstationFilter extends SQLFilter
{
    public const DENY = 0;
    public const GOD  = -1;

    /** -1 = God bypass, 0 = deny all, >0 = scope to that workstation */
    private int $wsId = self::DENY;

    /**
     * Only integers are accepted. Anything else throws here — not three
     * layers down as a silent zero.
     */
    public function setWsId(mixed $wsId): void
    {
        if (!is_int($wsId)) {
            throw new \InvalidArgumentException(sprintf(
                'WorkstationFilter::setWsId() expects int, got %s (value: %s)',
                get_debug_type($wsId),
                var_export($wsId, true),
            ));
        }
        $this->wsId = $wsId;
    }

    public function getWsId(): int
    {
        return $this->wsId;
    }

    public function addFilterConstraint(ClassMetadata $targetEntity, string $targetTableAlias): string
    {
        if (!$targetEntity->hasAssociation('owningWorkstation')
            && !$targetEntity->hasField('owningWorkstationId')
        ) {
            return '';
        }

        return match ($this->wsId) {
            self::GOD  => '',
            self::DENY => '1 = 0',
            default    => sprintf('%s.owning_workstation_id = %d', $targetTableAlias, $this->wsId),
        };
    }
}