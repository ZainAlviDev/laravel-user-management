<?php

namespace App\Services;

use App\Repositories\Contracts\DepartmentRepository;

final readonly class PlacementService
{
    public function __construct(private DepartmentRepository $departments) {}

    public function isValid(int $unitId, int $departmentId): bool
    {
        return $unitId > 0 && $departmentId > 0
            && $this->departments->belongsToUnit($departmentId, $unitId);
    }
}
