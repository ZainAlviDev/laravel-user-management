<?php

namespace App\Repositories;

use App\Models\Department;
use App\Models\Unit;
use App\Repositories\Contracts\OrganizationLookup;
use Illuminate\Support\Collection;

final class EloquentOrganizationLookup implements OrganizationLookup
{
    public function units(int $companyId): Collection
    {
        return Unit::where('company_id', $companyId)->orderBy('name')->get(['id', 'name']);
    }

    public function departments(int $companyId, int $unitId): Collection
    {
        return Department::where('unit_id', $unitId)
            ->whereRelation('unit', 'company_id', $companyId)
            ->orderBy('name')->get(['id', 'name']);
    }
}
