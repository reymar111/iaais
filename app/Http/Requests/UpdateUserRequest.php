<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('user')?->id;

        return [
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'role'       => ['required', Rule::enum(UserRole::class)],
            'program_id' => [
                Rule::requiredIf(fn () => ! in_array($this->input('role'), [UserRole::Admin->value, UserRole::Dean->value], true)),
                'nullable',
                'exists:programs,id',
            ],
            'is_active'  => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'program_id.required' => 'A program is required for this role.',
        ];
    }
}
