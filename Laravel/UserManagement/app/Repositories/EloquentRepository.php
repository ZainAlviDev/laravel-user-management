<?php

namespace App\Repositories;

use App\Repositories\Contracts\ModelRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * @template T of Model
 *
 * @implements ModelRepository<T>
 */
abstract class EloquentRepository implements ModelRepository
{
    /** @return class-string<T> */
    abstract protected function model(): string;

    public function query(): Builder
    {
        return $this->model()::query();
    }

    public function find(int $id): ?Model
    {
        return $this->query()->find($id);
    }

    public function save(Model $entity): void
    {
        $this->checkType($entity);
        $entity->saveOrFail();
    }

    public function delete(Model $entity): void
    {
        $this->checkType($entity);
        $entity->deleteOrFail();
    }

    private function checkType(Model $entity): void
    {
        $model = $this->model();
        if (! $entity instanceof $model) {
            throw new InvalidArgumentException("Expected an instance of {$model}.");
        }
    }
}
