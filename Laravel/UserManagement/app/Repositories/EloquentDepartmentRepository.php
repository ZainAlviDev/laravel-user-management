<?php

namespace App\Repositories;

use App\Models\Department;
use App\Repositories\Contracts\DepartmentRepository;

/** @extends EloquentRepository<Department> */
final class EloquentDepartmentRepository extends EloquentRepository implements DepartmentRepository
{
    protected function model(): string
    {
        return Department::class;
    }

    public function belongsToUnit(int $departmentId, int $unitId): bool
    {
        return $this->query()->whereKey($departmentId)->where('unit_id', $unitId)->exists();
    }
}
