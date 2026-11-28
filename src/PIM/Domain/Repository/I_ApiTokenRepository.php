<?php

declare(strict_types=1);

namespace App\PIM\Domain\Repository;

use App\PIM\Domain\Entity\ApiToken\M_ApiToken;

interface I_ApiTokenRepository
{
    public function findOneById(int $id): ?M_ApiToken;
    public function findOneByJti(string $jti): ?M_ApiToken;

    /** @return M_ApiToken[] */
    public function findAllOrdered(): array;

    public function save(M_ApiToken $token): void;
}