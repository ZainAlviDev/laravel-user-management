<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\UnitRepository;
use App\Repositories\Contracts\UserRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

final readonly class UserService
{
    public function __construct(
        private UserRepository $users,
        private UnitRepository $units,
        private PermissionService $rights,
        private PlacementService $placement,
    ) {}

    public function create(int $actorId, int $companyId, array $data): User
    {
        $this->rights->authorize($actorId, 'users.create');
        $this->rights->authorize($actorId, 'rights.manage');

        foreach (['name', 'email'] as $key) {
            if (is_string($data[$key] ?? null)) {
                $data[$key] = trim($data[$key]);
            }
        }
        if (is_string($data['email'] ?? null)) {
            $data['email'] = mb_strtolower($data['email']);
        }

        $input = validator($data, self::rules())->validate();
        $unit = $this->units->find($input['unit_id']);
        if ($unit?->company_id !== $companyId ||
            ! $this->placement->isValid($input['unit_id'], $input['department_id'])) {
            throw ValidationException::withMessages(['department_id' => 'Invalid company, unit or department.']);
        }

        return DB::transaction(function () use ($actorId, $input) {
            // User casts the password to a hash when assigned.
            $user = new User([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
                'department_id' => $input['department_id'],
            ]);
            $this->users->save($user);
            $this->rights->assignGroups($actorId, $user->id, $input['group_ids']);

            return $user;
        });
    }

    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers()->symbols()],
            'unit_id' => ['required', 'integer', 'min:1'],
            'department_id' => ['required', 'integer', 'min:1'],
            'group_ids' => ['required', 'array', 'min:1'],
            'group_ids.*' => ['integer', 'min:1'],
        ];
    }
}
