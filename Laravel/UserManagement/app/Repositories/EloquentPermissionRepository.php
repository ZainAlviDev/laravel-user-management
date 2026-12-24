<?php

namespace App\Repositories;

use App\Models\Permission;
use App\Repositories\Contracts\PermissionRepository;

/** @extends EloquentRepository<Permission> */
final class EloquentPermissionRepository extends EloquentRepository implements PermissionRepository
{
    protected function model(): string
    {
        return Permission::class;
    }
}
