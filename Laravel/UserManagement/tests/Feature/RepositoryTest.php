<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Permission;
use App\Models\User;
use App\Repositories\Contracts\AccessRepository;
use App\Repositories\Contracts\GroupRepository;
use App\Repositories\Contracts\OrganizationLookup;
use App\Repositories\Contracts\PermissionRepository;
use App\Repositories\Contracts\UserRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_read_write_and_access_assignments(): void
    {
        $users = app(UserRepository::class);
        $user = User::factory()->make();
        $users->save($user);
        $group = new Group(['name' => 'Editor']);
        app(GroupRepository::class)->save($group);
        $right = new Permission(['code' => 'users.update', 'module' => 'users']);
        app(PermissionRepository::class)->save($right);
        $access = app(AccessRepository::class);
        $access->syncGroups($user->id, [$group->id, $group->id]);
        $access->syncGrants($group->id, [$right->id, $right->id]);
        $this->assertTrue($access->hasGroupGrant($user->id, $right->id));

        foreach ([false, true, null] as $value) {
            $access->setOverride($user->id, $right->id, $value);
            $this->assertSame($value, $access->getOverride($user->id, $right->id));
        }

        $access->syncGrants($group->id, []);
        $this->assertFalse($access->hasGroupGrant($user->id, $right->id));
        $access->syncGroups($user->id, []);
        $this->assertDatabaseCount('group_user', 0);
        $user->name = 'Ali Khan';
        $users->save($user);
        $this->assertSame('Ali Khan', $users->find($user->id)->name);
        $users->delete($user);
        $this->assertNull($users->find($user->id));
    }

    public function test_dropdowns_are_scoped_to_the_company_and_unit(): void
    {
        $department = User::factory()->create()->department;
        $unit = $department->unit;
        $lookup = app(OrganizationLookup::class);
        $this->assertSame($unit->id, $lookup->units($unit->company_id)->sole()->id);
        $this->assertTrue($lookup->departments($unit->company_id + 1, $unit->id)->isEmpty());
        $this->assertSame($department->id, $lookup->departments($unit->company_id, $unit->id)->sole()->id);
    }
}
