<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Group;
use App\Models\Permission;
use App\Models\User;
use App\Services\PlacementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlacementTest extends TestCase
{
    use RefreshDatabase;

    public function test_department_must_belong_to_selected_unit(): void
    {
        $company = Company::create(['name' => 'Demo']);
        $lahore = $company->units()->create(['name' => 'Lahore']);
        $karachi = $company->units()->create(['name' => 'Karachi']);
        $department = $lahore->departments()->create(['name' => 'IT']);
        $karachi->departments()->create(['name' => 'IT']);

        $service = $this->app->make(PlacementService::class);
        $this->assertTrue($service->isValid($lahore->id, $department->id));
        $this->assertFalse($service->isValid($karachi->id, $department->id));
        $this->assertFalse($service->isValid($lahore->id, 99));
        $this->assertFalse($service->isValid(0, $department->id));
        $this->assertFalse($service->isValid($lahore->id, -1));
    }

    public function test_memberships_grants_and_overrides_are_independent(): void
    {
        $user = User::factory()->create();
        $group = Group::create(['name' => 'Editor']);
        $permission = Permission::create(['code' => 'users.update', 'module' => 'Users']);
        $user->groups()->attach($group);
        $group->permissions()->attach($permission);
        $user->permissionOverrides()->attach($permission, ['is_allowed' => false]);

        $this->assertSame('Demo', $user->department->unit->company->name);
        $this->assertTrue($user->groups->sole()->permissions->sole()->is($permission));
        $this->assertSame(0, $user->permissionOverrides->sole()->pivot->is_allowed);
        $user->delete();
        $this->assertDatabaseCount('user_permission', 0);
        $this->assertDatabaseCount('group_user', 0);
        $this->assertDatabaseCount('group_permission', 1);
    }
}
