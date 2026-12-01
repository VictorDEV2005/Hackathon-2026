<?php

namespace App\Http\Requests\Environmental;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSampleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'discharge_point_id' => ['required', 'integer', Rule::exists('discharge_points', 'id')],
            'laboratory_id' => ['required', 'integer', Rule::exists('laboratories', 'id')],
            'scheduled_at' => ['required', 'date', 'after_or_equal:today'],
            'parameters' => ['required', 'array', 'min:1'],
            'parameters.*' => ['string', Rule::in(array_keys(config('environmental.parameters')))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'discharge_point_id' => 'punto de descarga',
            'laboratory_id' => 'laboratorio',
            'scheduled_at' => 'fecha propuesta',
            'parameters' => 'parámetros',
        ];
    }
}
