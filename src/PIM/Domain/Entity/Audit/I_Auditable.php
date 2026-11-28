<?php

namespace App\PIM\Domain\Entity\Audit;

interface I_Auditable
{
    /** Stable identifier for the audit log, e.g. "product". */
    public static function auditEntityType(): string;

    /** Primary key as int (already on your entities). */
    public function getId(): ?int;
}