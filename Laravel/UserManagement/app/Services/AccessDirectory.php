<?php

namespace App\Services;

use App\Models\Group;
use App\Models\User;
use App\Repositories\Contracts\GroupRepository;
use App\Repositories\Contracts\PermissionRepository;
use App\Repositories\Contracts\UserRepository;
use App\Support\PaginatesTables;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class AccessDirectory
{
    use PaginatesTables;

    public function __construct(
        private GroupRepository $groups,
        private UserRepository $users,
        private PermissionRepository $permissions,
        private PermissionService $rights,
        private GroupService $creator,
    ) {}

    public function groups(array $filters): array
    {
        Gate::authorize('groups.view');
        $query = $this->groups->query()->withCount('users');
        $total = $query->count();
        $manage = Gate::allows('rights.manage');
        if ($manage) {
            $query->with('permissions');
        }
        if (($filters['search'] ?? '') !== '') {
            $query->where('name', 'like', '%'.$filters['search'].'%');
        }
        if ($module = $filters['module'] ?? null) {
            $query->whereRelation('permissions', 'module', $module);
        }

        return $this->page($query, $filters, ['id' => 'id', 'name' => 'name'], fn ($group) => [
            'id' => $group->id, 'name' => $group->name, 'members' => $group->users_count,
            'permissionIds' => $manage ? $group->permissions->modelKeys() : [],
        ]) + [
            'total' => $total, 'create' => Gate::allows('groups.create'),
            'edit' => Gate::allows('groups.update'), 'delete' => Gate::allows('groups.delete'),
            'permissions' => $manage ? $this->permissions->query()->orderBy('code')->get(['id', 'code', 'module']) : [],
        ];
    }

    public function save(User $actor, array $data, ?Group $group = null): array
    {
        $ids = $data['permission_ids'] ?? [];
        if (! $group) {
            $this->creator->create($actor->id, $data['name'], $ids);
        } else {
            Gate::authorize('groups.update');
            DB::transaction(function () use ($actor, $group, $data, $ids) {
                $group->name = $data['name'];
                $this->groups->save($group);
                if (Gate::allows('rights.manage') || $ids) {
                    $this->rights->assignGrants($actor->id, $group->id, $ids);
                    $this->protectAccess($actor);
                }
            });
        }

        return ['message' => 'Group saved.'];
    }

    public function delete(Group $group): array
    {
        Gate::authorize('groups.delete');
        if ($group->users()->exists()) {
            throw ValidationException::withMessages(['group' => 'Reassign members before deleting this group.']);
        }
        $this->groups->delete($group);

        return ['message' => 'Group deleted.'];
    }

    public function rights(array $filters): array
    {
        Gate::authorize('rights.view');
        $query = $this->users->query()->crossJoin('permissions')
            ->select('users.id', 'users.name', 'users.email', 'permissions.code', 'permissions.id as permission_id')
            ->with(['groups.permissions', 'permissionOverrides']);
        $total = $query->count();
        if ($module = $filters['module'] ?? null) {
            $query->where('permissions.module', $module);
        }
        if ($group = $filters['group'] ?? null) {
            $query->whereHas('groups', fn ($q) => $q->whereKey($group));
        }
        if (($filters['search'] ?? '') !== '') {
            $term = '%'.$filters['search'].'%';
            $query->where(fn ($q) => $q->where('users.name', 'like', $term)
                ->orWhere('users.email', 'like', $term)->orWhere('permissions.code', 'like', $term));
        }

        return $this->page($query, $filters, ['id' => 'users.id', 'name' => 'users.name', 'code' => 'permissions.code'],
            function ($user) {
                return [
                    'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'code' => $user->code,
                    'permissionId' => $user->permission_id,
                ] + $this->rights->loadedDecision($user, $user->code);
            }) + [
                'total' => $total, 'edit' => Gate::allows('rights.manage'),
                'groups' => $this->groups->query()->orderBy('name')->get(['id', 'name']),
                'modules' => $this->permissions->query()->distinct()->orderBy('module')->pluck('module'),
            ];
    }

    public function override(User $actor, int $target, int $permission, string $decision): array
    {
        $value = match ($decision) {
            'allow' => true, 'deny' => false, 'inherit' => null,
        };
        DB::transaction(function () use ($actor, $target, $permission, $value) {
            $this->rights->setOverride($actor->id, $target, $permission, $value);
            if ($actor->id === $target) {
                $this->protectAccess($actor);
            }
        });

        return ['message' => 'Override saved.'];
    }

    private function protectAccess(User $actor): void
    {
        if (! $this->rights->allows($actor->id, 'rights.manage')) {
            throw ValidationException::withMessages(['permission' => 'You cannot remove your own rights management access.']);
        }
    }
}
