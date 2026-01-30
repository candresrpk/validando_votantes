<?php

namespace App\Http\Requests\Admin\Roles;

use Illuminate\Foundation\Http\FormRequest;

class RoleUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:roles,name,'.$this->role->id],
            'permissions' => ['required', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'El nombre de rol ya está en uso.',
        ];
    }
}
