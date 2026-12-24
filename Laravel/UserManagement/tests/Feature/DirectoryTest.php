<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $viewer;

    private User $editor;

    private User $ali;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::whereName('Admin')->firstOrFail();
        $this->viewer = User::whereName('Usman')->firstOrFail();
        $this->editor = User::whereName('Sara')->firstOrFail();
        $this->ali = User::whereName('Ali')->firstOrFail();
    }

    private function profile(): array
    {
        return [
            'name' => 'Updated',
            'email' => 'updated@example.test',
            'department_id' => $this->viewer->department_id,
            'unit_id' => $this->viewer->department->unit_id,
        ];
    }

    public function test_direct_requests_enforce_permissions(): void
    {
        $path = '/users/'.$this->viewer->id;
        $this->actingAs($this->viewer);
        $this->getJson('/users')->assertOk()->assertJsonPath('create', false);
        $this->postJson('/users', [])->assertForbidden();
        $this->postJson($path, $this->profile())->assertForbidden();
        $this->getJson('/groups')->assertForbidden();
        $this->getJson('/rights')->assertForbidden();
        $this->postJson('/groups', ['name' => 'Extra'])->assertForbidden();
        $this->postJson('/rights/'.$this->viewer->id.'/1', ['decision' => 'allow'])->assertForbidden();
        $this->actingAs($this->editor);
        $this->postJson($path.'/delete')->assertForbidden();
        $this->postJson('/users/'.$this->admin->id, $this->profile())->assertForbidden();
        $this->postJson($path, $this->profile() + ['group_ids' => [$this->admin->groups->sole()->id]])
            ->assertUnprocessable();
        $this->postJson($path, $this->profile())->assertOk();
        $this->assertSame('Updated', $this->viewer->refresh()->name);
        $this->assertSame('Viewer', $this->viewer->groups->sole()->name);
        $this->actingAs($this->ali);
        $this->postJson($path, $this->profile())->assertForbidden();
        $this->postJson('/users/'.$this->admin->id.'/delete')->assertForbidden();
        $this->postJson('/users/'.$this->ali->id.'/delete')->assertForbidden();
        $this->postJson($path.'/delete')->assertOk();
        $this->assertModelMissing($this->viewer);
    }

    public function test_create_validates_email_password_and_department(): void
    {
        $this->actingAs($this->admin);
        $input = $this->profile() + ['group_ids' => [$this->viewer->groups->sole()->id], 'password' => 'Example!123'];
        $this->postJson('/users', ['password' => 'weak', 'email' => $this->ali->email] + $input)
            ->assertJsonValidationErrors(['password', 'email']);
        $this->postJson('/users', ['unit_id' => $this->admin->department->unit_id] + $input)
            ->assertJsonValidationErrors('department_id');
        $this->postJson('/users', $input)->assertCreated();
        $this->getJson('/users?search=updated')->assertJsonPath('filtered', 1)
            ->assertJsonPath('rows.0.roles', 'Viewer')->assertJsonMissingPath('rows.0.password');
    }

    public function test_all_tables_page_filter_and_sort_on_the_server(): void
    {
        $this->actingAs($this->admin);
        $group = Group::whereName('Viewer')->firstOrFail();
        foreach (range(10, 21) as $number) {
            $extra = Group::create(['name' => 'Extra '.$number]);
            $extra->permissions()->attach(Permission::whereCode('users.view')->firstOrFail());
            $user = User::factory()->create(['name' => 'Extra '.$number, 'department_id' => $this->viewer->department_id]);
            $user->groups()->attach($group);
        }
        $params = '?sort=name&dir=asc&page=2&search=Extra';
        $this->getJson('/users'.$params.'&group='.$group->id.'&unit='.$this->viewer->department->unit_id)
            ->assertOk()->assertJsonCount(2, 'rows')->assertJsonPath('rows.0.name', 'Extra 20');
        $this->getJson('/groups'.$params.'&module=users')->assertOk()
            ->assertJsonCount(2, 'rows')->assertJsonPath('rows.0.name', 'Extra 20');
        $this->getJson('/rights'.$params.'&module=users&group='.$group->id)
            ->assertOk()->assertJsonCount(10, 'rows')->assertJsonPath('filtered', 48);
        $this->getJson('/users?sort=password')->assertUnprocessable();
        foreach (['users', 'groups', 'rights'] as $table) {
            $this->getJson("/$table?per_page=15")->assertUnprocessable();
            foreach ([10, 20, 50, 100] as $size) {
                $response = $this->getJson("/$table?per_page=$size")->assertOk();
                $response->assertJsonCount(min($size, $response->json('filtered')), 'rows');
            }
        }
        $this->getJson('/rights?per_page=50&page=2')->assertOk()->assertJsonCount(50, 'rows');
    }

    public function test_rights_changes_apply_to_subsequent_requests(): void
    {
        $permission = Permission::whereCode('users.update')->firstOrFail();
        $path = '/rights/'.$this->ali->id.'/'.$permission->id;
        $this->actingAs($this->admin)->postJson($path, ['decision' => 'inherit'])->assertOk();
        $this->actingAs($this->ali)->postJson('/users/'.$this->viewer->id, $this->profile())->assertOk();
        $this->actingAs($this->admin)->postJson($path, ['decision' => 'deny'])->assertOk();
        $this->actingAs($this->ali)->postJson('/users/'.$this->viewer->id, $this->profile())->assertForbidden();
    }
}
