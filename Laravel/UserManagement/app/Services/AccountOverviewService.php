<?php

namespace App\Services;

use App\Models\User;

final readonly class AccountOverviewService
{
    public function __construct(private PermissionService $rights) {}

    public function forUser(User $user): array
    {
        $user->loadMissing('groups', 'department.unit');
        $actions = [];
        foreach (['View', 'Create', 'Update', 'Delete'] as $label) {
            $actions[$label] = $this->rights->allows($user->id, 'users.'.strtolower($label))
                && ($label !== 'Create' || $this->rights->allows($user->id, 'rights.manage'));
        }

        return compact('user', 'actions');
    }
}
