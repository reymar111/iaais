<?php

namespace App\Http\Requests;

use App\Enums\DocumentStatus;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $document = $this->route('document');

        return $this->user()->isFaculty()
            && $document->uploaded_by === $this->user()->id
            && in_array($document->status, [
                DocumentStatus::Draft,
                DocumentStatus::ReturnedByChair,
            ]);
    }

    public function rules(): array
    {
        return [
            'title'              => ['required', 'string', 'max:255'],
            'description'        => ['nullable', 'string', 'max:2000'],
            'category_id'        => ['required', 'exists:document_categories,id'],
            'academic_period_id' => ['required', 'exists:academic_periods,id'],
            'new_files'          => ['nullable', 'array'],
            'new_files.*'        => ['required', 'file', 'mimes:pdf,docx,jpg,jpeg,png', 'max:10240'],
            'remove_versions'    => ['nullable', 'array'],
            'remove_versions.*'  => ['required', 'integer', 'exists:document_versions,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'new_files.*.mimes' => 'Only PDF, DOCX, JPG, and PNG files are allowed.',
            'new_files.*.max'   => 'Each file must not exceed 10 MB.',
        ];
    }
}
