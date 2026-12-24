<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\User;
use App\Services\GroupService;
use App\Services\PermissionService;
use App\Services\UserService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private PermissionService $rights;

    private GroupService $groups;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actor = User::factory()->create();
        $this->rights = app(PermissionService::class);
        $this->groups = app(GroupService::class);

        foreach (['users.create', 'groups.create', 'rights.manage'] as $code) {
            $permission = Permission::create(['code' => $code, 'module' => explode('.', $code)[0]]);
            $this->actor->permissionOverrides()->attach($permission, ['is_allowed' => true]);
        }
    }

    private function createUser(array $groups, array $changes = []): User
    {
        $department = $this->actor->department;

        return app(UserService::class)->create($this->actor->id, $department->unit->company_id, $changes + [
            'name' => 'Ali',
            'email' => ' Ali@Example.test ',
            'password' => 'Example9!',
            'unit_id' => $department->unit_id,
            'department_id' => $department->id,
            'group_ids' => $groups,
        ]);
    }

    public function test_effective_rights_follow_membership_and_overrides(): void
    {
        $update = Permission::create(['code' => 'users.update', 'module' => 'users']);
        $editor = $this->groups->create($this->actor->id, 'Editor', [$update->id]);
        $viewer = $this->groups->create($this->actor->id, 'Viewer');
        $user = $this->createUser([$viewer->id, $editor->id, $editor->id]);
        $this->assertSame('ali@example.test', $user->email);
        $this->assertTrue(Hash::check('Example9!', $user->password));
        $this->assertFalse($this->rights->allows($user->id, 'unknown'));
        $this->assertTrue($this->rights->allows($user->id, $update->code));

        $this->rights->setOverride($this->actor->id, $user->id, $update->id, false);
        $this->assertFalse($this->rights->allows($user->id, $update->code));
        $this->rights->setOverride($this->actor->id, $user->id, $update->id, null);
        $this->assertTrue($this->rights->allows($user->id, $update->code));
        $this->rights->assignGroups($this->actor->id, $user->id, [$viewer->id]);
        $this->assertFalse($this->rights->allows($user->id, $update->code));
        $this->rights->setOverride($this->actor->id, $user->id, $update->id, true);
        $this->assertTrue($this->rights->allows($user->id, $update->code));

        $this->expectException(AuthorizationException::class);
        $this->rights->setOverride($user->id, $user->id, $update->id, true);
    }

    public function test_create_alone_does_not_allow_group_assignment(): void
    {
        $viewer = $this->groups->create($this->actor->id, 'Viewer');
        $manage = Permission::where('code', 'rights.manage')->firstOrFail();
        $this->rights->setOverride($this->actor->id, $this->actor->id, $manage->id, false);
        $this->assertTrue($this->rights->allows($this->actor->id, 'users.create'));
        $this->expectException(AuthorizationException::class);
        $this->createUser([$viewer->id]);
    }

    public function test_failed_assignment_rolls_back_user(): void
    {
        try {
            $this->createUser([999]);
            $this->fail('Expected an unknown group error.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('group_ids', $error->errors());
            $this->assertDatabaseCount('users', 1);
        }
    }

    public function test_failed_grant_rolls_back_group(): void
    {
        try {
            $this->groups->create($this->actor->id, 'Invalid', [999]);
            $this->fail('Expected an unknown permission error.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('permission_ids', $error->errors());
            $this->assertDatabaseCount('groups', 0);
        }
    }

    public function test_invalid_input_is_rejected(): void
    {
        $viewer = $this->groups->create($this->actor->id, 'Viewer');
        foreach (['password' => 'weak', 'email' => strtoupper($this->actor->email), 'department_id' => 999] as $key => $value) {
            try {
                $this->createUser([$viewer->id], [$key => $value]);
                $this->fail("Expected validation failure for $key.");
            } catch (ValidationException $error) {
                $this->assertArrayHasKey($key, $error->errors());
            }
        }
        $this->assertDatabaseCount('users', 1);
    }
}
