<?php

namespace App\Http\Requests\Environmental;

use App\Models\DischargePoint;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreMeasurementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'discharge_point_id' => ['required', 'integer', Rule::exists('discharge_points', 'id')],
            'sampled_at' => ['required', 'date', 'before_or_equal:now'],
            'parameter_code' => ['required', 'string', 'max:50'],
            'measured_value' => ['required', 'numeric'],
            'unit' => ['required', 'string', Rule::in(config('environmental.units'))],
            'analysis_method' => ['nullable', 'string', 'max:150'],
            'laboratory_id' => ['nullable', 'integer', Rule::exists('laboratories', 'id')],
            'source_name' => ['nullable', 'string', 'max:150'],
            'evidence' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $point = DischargePoint::find($this->input('discharge_point_id'));

                if ($point && ! in_array($this->input('parameter_code'), $point->parameters ?? [], true)) {
                    $validator->errors()->add('parameter_code', 'El parámetro no está configurado para este punto de descarga.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'discharge_point_id' => 'punto de descarga',
            'sampled_at' => 'fecha de muestreo',
            'parameter_code' => 'parámetro',
            'measured_value' => 'valor',
            'unit' => 'unidad',
            'evidence' => 'evidencia',
        ];
    }
}
