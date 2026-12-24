<?php

namespace App\Policies;

use App\Models\User;
use App\Services\PermissionService;

final readonly class UserPolicy
{
    public function __construct(private PermissionService $rights) {}

    public function viewAny(User $actor): bool
    {
        return $this->rights->allows($actor->id, 'users.view');
    }

    public function create(User $actor): bool
    {
        return $this->rights->allows($actor->id, 'users.create') && $this->manageRoles($actor);
    }

    public function manageRoles(User $actor): bool
    {
        return $this->rights->allows($actor->id, 'rights.manage');
    }

    public function update(User $actor, User $target): bool
    {
        return $this->rights->allows($actor->id, 'users.update') && $this->accessible($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        return ! $actor->is($target) && $this->rights->allows($actor->id, 'users.delete')
            && $this->accessible($actor, $target);
    }

    private function accessible(User $actor, User $target): bool
    {
        return $actor->department->unit->company_id === $target->department->unit->company_id
            && ($this->manageRoles($actor) || ! $this->manageRoles($target));
    }
}
