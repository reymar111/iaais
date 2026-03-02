<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WorkflowActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization is handled per-action in DocumentWorkflowController via policy
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => [
                'required',
                'string',
                Rule::in([
                    'submit',
                    'approve',
                    'return_by_chair',
                    'transmit',
                    'accept',
                    'return_by_dean',
                    'resubmit',
                ]),
            ],

            // Remarks are required only for return actions
            'remarks' => [
                Rule::requiredIf(fn () => in_array(
                    $this->input('action'),
                    ['return_by_chair', 'return_by_dean'],
                )),
                'nullable',
                'string',
                'max:1000',
            ],

            // Optional replacement file on resubmit
            'file' => [
                'nullable',
                'file',
                'mimes:pdf,docx,doc,jpg,jpeg,png',
                'max:10240', // 10 MB
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'action.required' => 'An action is required.',
            'action.in'       => 'The selected action is not valid.',
            'remarks.required_if' => 'Remarks are required when returning a document.',
        ];
    }
}
