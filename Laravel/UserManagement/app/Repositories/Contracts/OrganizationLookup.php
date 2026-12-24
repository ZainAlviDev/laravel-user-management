<?php

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;

interface OrganizationLookup
{
    public function units(int $companyId): Collection;

    public function departments(int $companyId, int $unitId): Collection;
}
