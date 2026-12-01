<?php

namespace App\Http\Requests\Environmental;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCriterionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'discharge_point_id' => ['required', 'integer', Rule::exists('discharge_points', 'id')],
            'parameter_code' => ['required', 'string', Rule::in(array_keys(config('environmental.parameters')))],
            'type' => ['required', Rule::in(['max', 'min', 'range', 'not_applicable'])],
            'lower_limit' => ['nullable', 'numeric', 'required_if:type,min,range'],
            'upper_limit' => ['nullable', 'numeric', 'required_if:type,max,range'],
            'unit' => ['required', 'string', Rule::in(config('environmental.units'))],
            'effective_from' => ['required', 'date'],
            'proximity_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'reference' => ['required', 'string', 'max:200'],
            'is_illustrative' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->input('type') === 'range' && (float) $this->input('lower_limit') > (float) $this->input('upper_limit')) {
                    $validator->errors()->add('upper_limit', 'El máximo debe ser mayor o igual que el mínimo.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'discharge_point_id' => 'punto de descarga',
            'parameter_code' => 'parámetro',
            'lower_limit' => 'mínimo',
            'upper_limit' => 'máximo',
            'effective_from' => 'vigencia',
            'proximity_percent' => 'banda de proximidad',
            'reference' => 'referencia',
        ];
    }
}
