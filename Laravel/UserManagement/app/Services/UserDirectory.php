<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\GroupRepository;
use App\Repositories\Contracts\OrganizationLookup;
use App\Repositories\Contracts\UserRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class UserDirectory
{
    public function __construct(
        private UserRepository $users,
        private GroupRepository $groups,
        private OrganizationLookup $lookup,
        private PermissionService $rights,
        private UserService $creator,
    ) {}

    private function company(User $actor): int
    {
        return $actor->department->unit->company_id;
    }

    public function page(User $actor, array $filters): array
    {
        Gate::authorize('viewAny', User::class);
        $company = $this->company($actor);
        $query = $this->users->query()->with(['groups.permissions', 'permissionOverrides', 'department.unit'])
            ->whereRelation('department.unit', 'company_id', $company);
        $total = $query->count();
        $term = trim($filters['search'] ?? '');
        if ($term !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', "%$term%")->orWhere('email', 'like', "%$term%"));
        }
        if ($unit = $filters['unit'] ?? null) {
            $query->whereRelation('department', 'unit_id', $unit);
        }
        if ($group = $filters['group'] ?? null) {
            $query->whereHas('groups', fn ($q) => $q->whereKey($group));
        }

        $page = $query->orderBy($filters['sort'] ?? 'id', $filters['dir'] ?? 'desc')
            ->orderBy('id')->paginate((int) ($filters['per_page'] ?? 10));
        $manage = $actor->can('manageRoles', User::class);
        $edit = $this->rights->allows($actor->id, 'users.update');
        $delete = $this->rights->allows($actor->id, 'users.delete');
        $rows = $page->getCollection()->map(function (User $user) use ($actor, $manage, $edit, $delete) {
            $accessible = $manage || ! $this->rights->loadedDecision($user, 'rights.manage')['allowed'];

            return [
                'id' => $user->id, 'name' => $user->name, 'email' => $user->email,
                'unitId' => $user->department->unit_id, 'unit' => $user->department->unit->name,
                'departmentId' => $user->department_id, 'department' => $user->department->name,
                'groupIds' => $user->groups->modelKeys(), 'roles' => $user->groups->pluck('name')->join(', '),
                'edit' => $accessible && $edit, 'delete' => $accessible && $delete && ! $actor->is($user),
                'manage' => $manage && ! $actor->is($user),
            ];
        });

        return [
            'rows' => $rows, 'total' => $total, 'filtered' => $page->total(),
            'units' => $this->lookup->units($company),
            'groups' => $this->groups->query()->orderBy('name')->get(['id', 'name']),
            'create' => $actor->can('create', User::class),
        ];
    }

    public function departments(User $actor, int $unit): Collection
    {
        Gate::authorize('viewAny', User::class);

        return $this->lookup->departments($this->company($actor), $unit);
    }

    public function save(User $actor, array $data, ?User $target): void
    {
        $company = $this->company($actor);
        if (! $target) {
            $this->creator->create($actor->id, $company, $data);

            return;
        }

        Gate::authorize('update', $target);
        if (! $this->lookup->departments($company, $data['unit_id'])->contains('id', $data['department_id'])) {
            throw ValidationException::withMessages(['department_id' => 'Choose a department in the selected unit.']);
        }

        DB::transaction(function () use ($actor, $target, $data) {
            $target->fill(collect($data)->only(['name', 'email', 'department_id'])->all());
            $this->users->save($target);
            if (isset($data['group_ids'])) {
                $this->rights->assignGroups($actor->id, $target->id, $data['group_ids']);
            }
        });
    }

    public function delete(User $target): void
    {
        Gate::authorize('delete', $target);
        $this->users->delete($target);
    }
}
