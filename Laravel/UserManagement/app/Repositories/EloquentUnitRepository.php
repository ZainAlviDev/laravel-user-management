<?php

namespace App\Repositories;

use App\Models\Unit;
use App\Repositories\Contracts\UnitRepository;

/** @extends EloquentRepository<Unit> */
final class EloquentUnitRepository extends EloquentRepository implements UnitRepository
{
    protected function model(): string
    {
        return Unit::class;
    }
}
