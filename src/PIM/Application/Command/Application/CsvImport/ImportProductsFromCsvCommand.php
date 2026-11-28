<?php

declare(strict_types=1);

namespace App\PIM\Application\Command\Application\CsvImport;

final readonly class ImportProductsFromCsvCommand
{
    public function __construct(
        public int $workstationId,
        public int $actorUserId,
        public string $csvPath,       // absolute path to the uploaded file
    ) {}
}