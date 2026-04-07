<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isDean() ?? false;
    }

    public function rules(): array
    {
        return [
            'type' => [
                'required',
                'string',
                Rule::in(['document_summary', 'submission_compliance', 'department_report', 'faculty_checklist']),
            ],

            'filters'                        => ['nullable', 'array'],
            'filters.academic_period_id'     => ['nullable', 'integer', 'exists:academic_periods,id'],
            'filters.program_id'             => ['nullable', 'integer', 'exists:programs,id'],
            'filters.document_category_id'   => ['nullable', 'integer', 'exists:document_categories,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'A report type is required.',
            'type.in'       => 'The selected report type is not valid.',
        ];
    }
}
