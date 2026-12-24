<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** @template T of Model */
interface ModelRepository
{
    /** @return Builder<T> */
    public function query(): Builder;

    /** @return T|null */
    public function find(int $id): ?Model;

    /** @param T $entity */
    public function save(Model $entity): void;

    /** @param T $entity */
    public function delete(Model $entity): void;
}
