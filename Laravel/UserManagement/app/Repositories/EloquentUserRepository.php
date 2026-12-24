<?php

namespace App\Repositories;

use App\Models\User;
use App\Repositories\Contracts\UserRepository;

/** @extends EloquentRepository<User> */
final class EloquentUserRepository extends EloquentRepository implements UserRepository
{
    protected function model(): string
    {
        return User::class;
    }
}
