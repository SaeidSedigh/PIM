<?php

namespace App\PIM\Application\CommandHandler\Etim;

use App\PIM\Application\Command\Etim\FillEtimFeatureValueCommand;
use App\PIM\Application\Service\Etim\EtimService;
use App\PIM\Domain\Repository\I_EtimFeatureRepository;

final readonly class FillEtimFeatureValueHandler
{
    public function __construct(
        private I_EtimFeatureRepository $features,
        private EtimService $etim,
    ) {}

    public function __invoke(FillEtimFeatureValueCommand $command): void
    {
        $feature = $this->features->findOneById($command->etimFeatureId)
            ?? throw new \DomainException('ETIM feature not found.');
        
        $this->etim->fillFeatureValue(
            $feature,
            $command->value,
            $command->notApplicable,
        );
    }
}