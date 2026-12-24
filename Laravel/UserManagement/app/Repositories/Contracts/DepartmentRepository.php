<?php

namespace App\Repositories\Contracts;

use App\Models\Department;

/** @extends ModelRepository<Department> */
interface DepartmentRepository extends ModelRepository
{
    public function belongsToUnit(int $departmentId, int $unitId): bool;
}
