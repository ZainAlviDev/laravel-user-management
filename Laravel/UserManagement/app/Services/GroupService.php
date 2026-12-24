<?php

namespace App\Services;

use App\Models\Group;
use App\Repositories\Contracts\GroupRepository;
use Illuminate\Support\Facades\DB;

final readonly class GroupService
{
    public function __construct(
        private GroupRepository $groups,
        private PermissionService $rights,
    ) {}

    public function create(int $actorId, string $name, array $permissionIds = []): Group
    {
        $this->rights->authorize($actorId, 'groups.create');
        $name = trim($name);
        validator(['name' => $name], ['name' => ['required', 'max:80', 'unique:groups,name']])->validate();

        return DB::transaction(function () use ($actorId, $name, $permissionIds) {
            $group = new Group(['name' => $name]);
            $this->groups->save($group);
            if ($permissionIds) {
                $this->rights->assignGrants($actorId, $group->id, $permissionIds);
            }

            return $group;
        });
    }
}
