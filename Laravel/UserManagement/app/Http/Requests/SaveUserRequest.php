<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\UserService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('target');

        return $target ? $this->user()->can('update', $target) : $this->user()->can('create', User::class);
    }

    public function rules(): array
    {
        $rules = UserService::rules();
        if ($target = $this->route('target')) {
            $rules['password'] = ['prohibited'];
            $rules['email'] = ['required', 'string', 'email', 'max:254', Rule::unique('users')->ignore($target)];
            if ($this->user()->is($target) || ! $this->user()->can('manageRoles', User::class)) {
                $rules['group_ids'] = ['missing'];
            } else {
                $rules['group_ids'] = ['sometimes', 'array', 'min:1'];
            }
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => mb_strtolower(trim($this->email))]);
        }
    }
}
