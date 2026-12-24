<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TableRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'per_page' => 'integer|in:10,20,50,100',
            'page' => 'integer|min:1|max:1000000', 'search' => 'nullable|string|max:150',
            'group' => 'nullable|integer|min:1', 'module' => 'nullable|string|max:50',
            'unit' => 'nullable|integer|min:1',
            'sort' => $this->is('users') ? 'in:name,email,id' : 'in:name,code,id',
            'dir' => 'in:asc,desc',
        ];
    }
}
