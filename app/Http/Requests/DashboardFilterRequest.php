<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DashboardFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'facility_id' => ['nullable', 'integer', 'exists:facilities,id'],
            'period' => ['nullable', 'date_format:Y-m'],
            'compare_period' => ['nullable', 'date_format:Y-m'],
            'granularity' => ['nullable', Rule::in(['daily', 'weekly', 'monthly'])],
        ];
    }

    public function messages(): array
    {
        return [
            'facility_id.exists' => 'La instalación seleccionada no es válida.',
            'period.date_format' => 'El periodo debe tener el formato AAAA-MM.',
            'compare_period.date_format' => 'El periodo comparativo debe tener el formato AAAA-MM.',
            'granularity.in' => 'La agrupación de tendencia debe ser diaria, semanal o mensual.',
        ];
    }
}