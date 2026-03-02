<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'      => ['required', Password::defaults()],
            'role'          => ['required', Rule::enum(UserRole::class)],
            'department_id' => [
                Rule::requiredIf(fn () => $this->input('role') !== UserRole::Admin->value),
                'nullable',
                'exists:departments,id',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'department_id.required' => 'A department is required for this role.',
        ];
    }
}
