<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'              => ['required', 'string', 'max:255'],
            'description'        => ['nullable', 'string', 'max:2000'],
            'category_id'        => ['required', 'exists:document_categories,id'],
            'academic_period_id' => ['required', 'exists:academic_periods,id'],
            'file'               => ['required', 'file', 'mimes:pdf,docx,jpg,jpeg,png', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimes' => 'Only PDF, DOCX, JPG, and PNG files are allowed.',
            'file.max'   => 'The file must not exceed 10 MB.',
        ];
    }
}
