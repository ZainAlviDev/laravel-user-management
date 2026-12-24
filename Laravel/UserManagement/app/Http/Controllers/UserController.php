<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveUserRequest;
use App\Http\Requests\TableRequest;
use App\Models\User;
use App\Services\UserDirectory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class UserController extends Controller
{
    public function __construct(private readonly UserDirectory $directory) {}

    public function index(TableRequest $request): JsonResponse
    {
        return response()->json($this->directory->page($request->user(), $request->validated()));
    }

    public function departments(Request $request, int $unit): JsonResponse
    {
        return response()->json($this->directory->departments($request->user(), $unit));
    }

    public function store(SaveUserRequest $request): JsonResponse
    {
        $this->directory->save($request->user(), $request->validated(), null);

        return response()->json(['message' => 'User added.'], 201);
    }

    public function update(SaveUserRequest $request, User $target): JsonResponse
    {
        $this->directory->save($request->user(), $request->validated(), $target);

        return response()->json(['message' => 'User updated.']);
    }

    public function destroy(User $target): JsonResponse
    {
        $this->directory->delete($target);

        return response()->json(['message' => 'User deleted.']);
    }
}
