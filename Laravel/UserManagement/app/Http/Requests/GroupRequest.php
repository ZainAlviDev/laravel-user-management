<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class GroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows($this->route('group') ? 'groups.update' : 'groups.create');
    }

    public function rules(): array
    {
        $unique = Rule::unique('groups', 'name');
        if ($group = $this->route('group')) {
            $unique->ignore($group);
        }

        return [
            'name' => ['required', 'string', 'max:80', $unique],
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ];
    }
}
