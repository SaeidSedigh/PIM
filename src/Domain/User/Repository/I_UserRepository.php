<?php

declare(strict_types=1);

namespace App\Domain\User\Repository;

use App\Domain\User\Entity\M_User;

interface I_UserRepository
{
    public function findOneById(int $id): ?M_User;
    public function findOneByUsername(string $username): ?M_User;
    public function findOneByApiKeyHash(string $hash): ?M_User;

    /** @return M_User[] every head (workstation_id = 0), ordered by username */
    public function findAllHeads(): array;

    /** @return M_User[] every sub-user of the given head, ordered by username */
    public function findSubUsersOf(int $headId): array;

    /** @return M_User[] every user, heads first then subs, ordered */
    public function findAllOrdered(): array;

    public function save(M_User $user): void;
}