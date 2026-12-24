<?php

namespace App\Providers;

use App\Models\User;
use App\Repositories;
use App\Repositories\Contracts;
use App\Services\PermissionService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(PermissionService $rights): void
    {
        foreach (['groups.view', 'groups.create', 'groups.update', 'groups.delete', 'rights.view', 'rights.manage'] as $code) {
            Gate::define($code, fn (User $actor) => $rights->allows($actor->id, $code));
        }
    }

    public function register(): void
    {
        $this->app->bind(Contracts\CompanyRepository::class, Repositories\EloquentCompanyRepository::class);
        $this->app->bind(Contracts\UnitRepository::class, Repositories\EloquentUnitRepository::class);
        $this->app->bind(Contracts\DepartmentRepository::class, Repositories\EloquentDepartmentRepository::class);
        $this->app->bind(Contracts\UserRepository::class, Repositories\EloquentUserRepository::class);
        $this->app->bind(Contracts\GroupRepository::class, Repositories\EloquentGroupRepository::class);
        $this->app->bind(Contracts\PermissionRepository::class, Repositories\EloquentPermissionRepository::class);
        $this->app->bind(Contracts\AccessRepository::class, Repositories\EloquentAccessRepository::class);
        $this->app->bind(Contracts\OrganizationLookup::class, Repositories\EloquentOrganizationLookup::class);
    }
}
