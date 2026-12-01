<?php

namespace App\Http\Requests\Environmental;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttachReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sample_id' => ['required', 'integer', Rule::exists('discharge_samples', 'id')],
            'received_at' => ['required', 'date', 'before_or_equal:today'],
            'report' => ['required', 'file', 'mimes:pdf', 'max:20480'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'sample_id' => 'estudio',
            'received_at' => 'fecha de recepción',
            'report' => 'informe',
        ];
    }
}
