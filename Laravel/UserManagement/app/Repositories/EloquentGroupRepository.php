<?php

namespace App\Repositories;

use App\Models\Group;
use App\Repositories\Contracts\GroupRepository;

/** @extends EloquentRepository<Group> */
final class EloquentGroupRepository extends EloquentRepository implements GroupRepository
{
    protected function model(): string
    {
        return Group::class;
    }
}
