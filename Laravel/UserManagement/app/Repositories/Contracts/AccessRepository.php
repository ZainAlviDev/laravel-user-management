<?php

namespace App\Repositories\Contracts;

interface AccessRepository
{
    public function syncGroups(int $userId, array $groupIds): void;

    public function syncGrants(int $groupId, array $permissionIds): void;

    public function setOverride(int $userId, int $permissionId, ?bool $allowed): void;

    public function getOverride(int $userId, int $permissionId): ?bool;

    public function hasGroupGrant(int $userId, int $permissionId): bool;
}
