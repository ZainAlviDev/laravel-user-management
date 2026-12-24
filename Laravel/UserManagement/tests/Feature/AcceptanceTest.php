<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Group;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::whereEmail('admin@example.test')->firstOrFail();
        $this->actingAs($this->admin);
    }

    private function input(): array
    {
        return [
            'name' => 'New User', 'email' => 'new@example.test', 'password' => 'Example!27',
            'unit_id' => $this->admin->department->unit_id,
            'department_id' => $this->admin->department_id,
            'group_ids' => [Group::whereName('Viewer')->firstOrFail()->id],
        ];
    }

    public function test_each_required_field_and_password_rule(): void
    {
        $valid = $this->input();
        foreach (array_keys($valid) as $field) {
            $this->postJson('/users', array_diff_key($valid, [$field => true]))
                ->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        foreach (['Ab1!', 'lowercase1!', 'UPPERCASE1!', 'NoDigits!', 'NoSymbols12'] as $weak) {
            $this->postJson('/users', ['password' => $weak] + $valid)->assertJsonValidationErrors('password');
        }
        foreach (['invalid', ' ADMIN@EXAMPLE.TEST '] as $email) {
            $this->postJson('/users', ['email' => $email] + $valid)->assertJsonValidationErrors('email');
        }
        $this->assertDatabaseCount('users', 4);
    }

    public function test_user_creation_multiple_groups_and_email_on_update(): void
    {
        $data = $this->input();
        $data['group_ids'][] = Group::whereName('Editor')->firstOrFail()->id;
        $this->postJson('/users', $data)->assertCreated();
        $user = User::whereEmail($data['email'])->firstOrFail();
        $this->assertTrue(Hash::check($data['password'], $user->password));
        $this->assertCount(2, $user->groups);
        unset($data['password']);
        $this->postJson("/users/$user->id", $data)->assertOk();
        $this->postJson("/users/$user->id", ['email' => $this->admin->email] + $data)
            ->assertJsonValidationErrors('email');
        $this->postJson("/users/$user->id", ['group_ids' => []] + $data)
            ->assertJsonValidationErrors('group_ids');
        $this->assertSame($data['email'], $user->refresh()->email);
        $this->assertCount(2, $user->groups);
    }

    public function test_company_dropdown_and_invalid_placement_on_edit(): void
    {
        $other = Company::create(['name' => 'Other'])->units()->create(['name' => 'Other unit']);
        $department = $other->departments()->create(['name' => 'HR']);
        $this->getJson("/units/$other->id/departments")->assertExactJson([]);
        $this->getJson('/users')->assertJsonMissing(['name' => 'Other unit']);
        $target = User::whereName('Sara')->firstOrFail();
        $data = ['name' => $target->name, 'email' => $target->email, 'unit_id' => $other->id, 'department_id' => $department->id];
        $this->postJson("/users/$target->id", $data)->assertJsonValidationErrors('department_id');
        $this->assertNotSame($department->id, $target->refresh()->department_id);
    }

    public function test_group_lifecycle_and_removal_of_grants(): void
    {
        $ids = Permission::whereModule('users')->pluck('id')->all();
        $this->assertCount(4, $ids);
        $this->postJson('/groups', ['name' => 'Custom', 'permission_ids' => $ids])->assertOk();
        $group = Group::whereName('Custom')->firstOrFail();
        $this->assertCount(4, $group->permissions);
        $this->postJson('/groups', ['name' => 'Custom'])->assertJsonValidationErrors('name');
        $this->postJson("/groups/$group->id", ['name' => 'Renamed', 'permission_ids' => []])->assertOk();
        $this->assertCount(0, $group->refresh()->permissions);
        $this->postJson("/groups/$group->id/delete")->assertOk();
        $this->assertModelMissing($group);
        $editor = Group::whereName('Editor')->firstOrFail();
        $this->postJson("/groups/$editor->id/delete")->assertUnprocessable();
        $this->assertModelExists($editor);
    }

    public function test_self_lockout_and_invalid_decisions_are_rejected(): void
    {
        $right = Permission::whereCode('rights.manage')->firstOrFail();
        $path = '/rights/'.$this->admin->id.'/'.$right->id;
        $this->postJson($path, ['decision' => 'invalid'])->assertUnprocessable();
        $this->postJson($path, ['decision' => 'deny'])->assertUnprocessable();
        $this->assertTrue($this->admin->can('rights.manage'));
        $this->assertDatabaseMissing('user_permission', ['user_id' => $this->admin->id, 'permission_id' => $right->id]);
    }

    public function test_explicit_allow_deny_inherit_and_default_deny_match_the_table(): void
    {
        $user = User::whereName('Usman')->firstOrFail();
        $permission = Permission::whereCode('users.update')->firstOrFail();
        foreach (['allow' => true, 'deny' => false, 'inherit' => false] as $decision => $expected) {
            $this->postJson("/rights/$user->id/$permission->id", compact('decision'))->assertOk();
            $this->getJson('/rights?search=users.update')->assertJsonFragment([
                'email' => $user->email, 'decision' => $decision, 'allowed' => $expected,
            ]);
            $this->assertSame($expected, $user->can('update', $user));
        }
        $this->assertDatabaseMissing('user_permission', ['user_id' => $user->id, 'permission_id' => $permission->id]);
    }

    public function test_table_sorting_in_both_directions_and_empty_results(): void
    {
        foreach (['users', 'groups', 'rights'] as $route) {
            foreach (['asc', 'desc'] as $direction) {
                $rows = $this->getJson("/$route?sort=name&dir=$direction&per_page=100")->assertOk()->json('rows');
                $names = array_column($rows, 'name');
                $expected = $names;
                sort($expected);
                $this->assertSame($direction === 'asc' ? $expected : array_reverse($expected), $names);
            }
            $this->getJson("/$route?search=NoResults987")->assertJsonPath('filtered', 0)->assertJsonCount(0, 'rows');
        }
    }
}
