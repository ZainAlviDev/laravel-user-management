<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\AccessRepository;
use App\Repositories\Contracts\GroupRepository;
use App\Repositories\Contracts\PermissionRepository;
use App\Repositories\Contracts\UserRepository;
use App\Support\PermissionDecision;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

final readonly class PermissionService
{
    public function __construct(
        private AccessRepository $access,
        private PermissionRepository $permissions,
        private GroupRepository $groups,
        private UserRepository $users,
    ) {}

    /** Use for table rows eager-loaded with groups.permissions and permissionOverrides. */
    public function loadedDecision(User $user, string $code): array
    {
        $grant = $user->groups->contains(fn ($group) => $group->permissions->contains('code', $code));
        $value = $user->permissionOverrides->firstWhere('code', $code)?->pivot->is_allowed;
        $override = $value === null ? null : (bool) $value;

        return [
            'grant' => $grant,
            'decision' => PermissionDecision::label($override),
            'allowed' => PermissionDecision::allows($override, $grant),
        ];
    }

    public function allows(int $userId, string $code): bool
    {
        $permission = $this->permissions->query()->where('code', $code)->first();
        if (! $permission || ! $this->users->find($userId)) {
            return false;
        }

        $override = $this->access->getOverride($userId, $permission->id);
        $grant = $override === null && $this->access->hasGroupGrant($userId, $permission->id);

        return PermissionDecision::allows($override, $grant);
    }

    public function authorize(int $actorId, string $code): void
    {
        if (! $this->allows($actorId, $code)) {
            throw new AuthorizationException;
        }
    }

    public function assignGroups(int $actorId, int $userId, array $groupIds): void
    {
        $this->authorize($actorId, 'rights.manage');
        $this->users->query()->findOrFail($userId);
        $ids = $this->ids($groupIds, 'group_ids');
        if (! $ids || $this->groups->query()->whereKey($ids)->count() !== count($ids)) {
            throw ValidationException::withMessages(['group_ids' => 'Select one or more valid groups.']);
        }
        $this->access->syncGroups($userId, $ids);
    }

    public function assignGrants(int $actorId, int $groupId, array $permissionIds): void
    {
        $this->authorize($actorId, 'rights.manage');
        $this->groups->query()->findOrFail($groupId);
        $ids = $this->ids($permissionIds, 'permission_ids');
        if ($this->permissions->query()->whereKey($ids)->count() !== count($ids)) {
            throw ValidationException::withMessages(['permission_ids' => 'Unknown permission.']);
        }
        $this->access->syncGrants($groupId, $ids);
    }

    public function setOverride(int $actorId, int $userId, int $permissionId, ?bool $allowed): void
    {
        $this->authorize($actorId, 'rights.manage');
        $this->permissions->query()->findOrFail($permissionId);
        $this->access->setOverride($userId, $permissionId, $allowed);
    }

    private function ids(array $values, string $field): array
    {
        validator([$field => $values], ["$field.*" => ['integer', 'min:1']])->validate();

        return array_values(array_unique(array_map('intval', $values)));
    }
}
