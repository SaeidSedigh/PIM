<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\Channel\M_Channel;

interface I_ChannelRepository
{
    public function findOneById(int $id): ?M_Channel;
    public function findOneByCode(int $workstationId, string $code): ?M_Channel;

    /** @return M_Channel[] */
    public function findAllOrdered(bool $onlyActive = false): array;

    /** @return M_Channel[] — active channels for this workstation, sorted */
    public function findActiveOrdered(): array;

    public function countChannelStates(int $channelId): int;

    public function save(M_Channel $channel): void;
    public function remove(M_Channel $channel): void;
}