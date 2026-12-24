<?php

namespace App\Http\Controllers;

use App\Http\Requests\GroupRequest;
use App\Http\Requests\TableRequest;
use App\Http\Route;
use App\Models\Group;
use App\Services\AccessDirectory;
use Illuminate\Http\Request;

final class AccessController extends Controller
{
    public function __construct(private readonly AccessDirectory $directory) {}

    #[Route('GET', '/groups')]
    public function groups(TableRequest $request): array
    {
        return $this->directory->groups($request->validated());
    }

    #[Route('GET', '/rights')]
    public function rights(TableRequest $request): array
    {
        return $this->directory->rights($request->validated());
    }

    #[Route('POST', '/groups')]
    public function create(GroupRequest $request): array
    {
        return $this->directory->save($request->user(), $request->validated());
    }

    #[Route('POST', '/groups/{group}')]
    public function update(GroupRequest $request, Group $group): array
    {
        return $this->directory->save($request->user(), $request->validated(), $group);
    }

    #[Route('POST', '/groups/{group}/delete')]
    public function delete(Group $group): array
    {
        return $this->directory->delete($group);
    }

    #[Route('POST', '/rights/{target}/{permission}')]
    public function override(Request $request, int $target, int $permission): array
    {
        $value = $request->validate(['decision' => 'required|in:allow,deny,inherit']);

        return $this->directory->override($request->user(), $target, $permission, $value['decision']);
    }
}
