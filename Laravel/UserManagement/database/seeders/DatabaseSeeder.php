<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Group;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('Demo accounts are restricted to local and testing environments.');
        }

        DB::transaction(function () {
            if (User::exists() || Group::exists() || Permission::exists() || Company::exists()) {
                $this->command?->info('Demo seeding skipped. Existing records were preserved.');

                return;
            }

            $company = Company::create(['name' => 'Demo']);
            $departments = [];
            foreach (['Lahore' => ['IT', 'HR'], 'Karachi' => ['IT', 'Sales']] as $city => $names) {
                $unit = $company->units()->create(['name' => $city]);
                foreach ($names as $name) {
                    $departments[$city][$name] = $unit->departments()->create(['name' => $name]);
                }
            }

            $permissions = [];
            foreach (['users', 'groups', 'companies', 'units', 'departments', 'rights'] as $module) {
                $actions = $module === 'rights' ? ['view', 'manage'] : ['create', 'view', 'update', 'delete'];
                foreach ($actions as $action) {
                    $code = "$module.$action";
                    $permissions[$code] = Permission::create(compact('code', 'module'))->id;
                }
            }

            $admin = Group::create(['name' => 'Admin']);
            $editor = Group::create(['name' => 'Editor']);
            $viewer = Group::create(['name' => 'Viewer']);
            $admin->permissions()->sync(array_values($permissions));
            $editor->permissions()->sync([$permissions['users.view'], $permissions['users.update']]);
            $viewer->permissions()->sync([$permissions['users.view']]);

            foreach ([
                ['Admin', 'admin', $admin, 'Lahore', 'HR'],
                ['Ali', 'ali', $editor, 'Lahore', 'IT'],
                ['Sara', 'sara', $editor, 'Karachi', 'IT'],
                ['Usman', 'usman', $viewer, 'Karachi', 'Sales'],
            ] as [$name, $login, $group, $city, $department]) {
                $user = User::create([
                    'name' => $name,
                    'email' => "$login@example.test",
                    'password' => 'RosterDemo!27',
                    'department_id' => $departments[$city][$department]->id,
                ]);
                $user->groups()->attach($group);
                if ($login === 'ali') {
                    $user->permissionOverrides()->attach([
                        $permissions['users.update'] => ['is_allowed' => false],
                        $permissions['users.delete'] => ['is_allowed' => true],
                    ]);
                }
            }
        });
    }
}
