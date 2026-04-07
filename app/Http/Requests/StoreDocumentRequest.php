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
        $user = $this->user();

        // Dean uploading a workflow category must specify which program the document belongs to.
        // Internal (repository) uploads and non-Dean users derive program_id from the user record.
        $programIdRules = $user?->isDean()
            ? ['nullable', 'exists:programs,id']
            : ['nullable'];

        return [
            'title'              => ['required', 'string', 'max:255'],
            'description'        => ['nullable', 'string', 'max:2000'],
            'category_id'        => ['required', 'exists:document_categories,id'],
            'program_id'         => $programIdRules,
            'academic_period_id' => ['required', 'exists:academic_periods,id'],
            'files'              => ['required', 'array', 'min:1'],
            'files.*'            => ['required', 'file', 'mimes:pdf,docx,jpg,jpeg,png', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'files.required'   => 'At least one file attachment is required.',
            'files.min'        => 'At least one file attachment is required.',
            'files.*.required' => 'Each attachment must have a file.',
            'files.*.mimes'    => 'Only PDF, DOCX, JPG, and PNG files are allowed.',
            'files.*.max'      => 'Each file must not exceed 10 MB.',
        ];
    }
}
