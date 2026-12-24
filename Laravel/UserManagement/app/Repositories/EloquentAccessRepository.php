<?php

namespace App\Repositories;

use App\Models\Group;
use App\Models\User;
use App\Repositories\Contracts\AccessRepository;
use Illuminate\Support\Facades\DB;

final class EloquentAccessRepository implements AccessRepository
{
    public function syncGroups(int $userId, array $groupIds): void
    {
        DB::transaction(fn () => User::findOrFail($userId)->groups()->sync($groupIds));
    }

    public function syncGrants(int $groupId, array $permissionIds): void
    {
        DB::transaction(fn () => Group::findOrFail($groupId)->permissions()->sync($permissionIds));
    }

    public function setOverride(int $userId, int $permissionId, ?bool $allowed): void
    {
        $overrides = User::findOrFail($userId)->permissionOverrides();
        if ($allowed === null) {
            $overrides->detach($permissionId);

            return;
        }

        $overrides->syncWithoutDetaching([$permissionId => ['is_allowed' => $allowed]]);
    }

    public function getOverride(int $userId, int $permissionId): ?bool
    {
        $value = User::findOrFail($userId)->permissionOverrides()
            ->whereKey($permissionId)->value('user_permission.is_allowed');

        return $value === null ? null : (bool) $value;
    }

    public function hasGroupGrant(int $userId, int $permissionId): bool
    {
        return User::findOrFail($userId)->groups()
            ->whereHas('permissions', fn ($query) => $query->whereKey($permissionId))
            ->exists();
    }
}
