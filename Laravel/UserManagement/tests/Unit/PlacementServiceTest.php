<?php

namespace Tests\Unit;

use App\Repositories\Contracts\DepartmentRepository;
use App\Services\PlacementService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PlacementServiceTest extends TestCase
{
    public static function invalidIds(): array
    {
        return [[0, 1], [1, 0], [-1, 1], [1, -1]];
    }

    #[DataProvider('invalidIds')]
    public function test_invalid_ids_skip_the_lookup(int $unit, int $department): void
    {
        $repository = $this->createMock(DepartmentRepository::class);
        $repository->expects($this->never())->method('belongsToUnit');
        $this->assertFalse((new PlacementService($repository))->isValid($unit, $department));
    }

    public function test_checks_the_exact_department_and_unit_pair(): void
    {
        $repository = $this->createMock(DepartmentRepository::class);
        $repository->expects($this->once())->method('belongsToUnit')->with(19, 7)->willReturn(true);
        $this->assertTrue((new PlacementService($repository))->isValid(7, 19));
    }
}
