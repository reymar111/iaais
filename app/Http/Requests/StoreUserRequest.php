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
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'   => ['required', Password::defaults()],
            'role'       => ['required', Rule::enum(UserRole::class)],
            'program_id' => [
                Rule::requiredIf(fn () => ! in_array($this->input('role'), [UserRole::Admin->value, UserRole::Dean->value], true)),
                'nullable',
                'exists:programs,id',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'program_id.required' => 'A program is required for this role.',
        ];
    }
}
