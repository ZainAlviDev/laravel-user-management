<?php

namespace App\Repositories;

use App\Models\Company;
use App\Repositories\Contracts\CompanyRepository;

/** @extends EloquentRepository<Company> */
final class EloquentCompanyRepository extends EloquentRepository implements CompanyRepository
{
    protected function model(): string
    {
        return Company::class;
    }
}
