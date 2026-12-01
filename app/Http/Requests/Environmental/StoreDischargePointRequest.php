<?php

namespace App\Http\Requests\Environmental;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDischargePointRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'facility_id' => ['required', 'integer', Rule::exists('facilities', 'id')],
            'code' => ['required', 'string', 'max:60', Rule::unique('discharge_points', 'code')->where('facility_id', $this->input('facility_id'))],
            'name' => ['required', 'string', 'max:150'],
            'destination' => ['nullable', 'string', 'max:200'],
            'parameters' => ['required', 'array', 'min:1'],
            'parameters.*' => ['string', Rule::in(array_keys(config('environmental.parameters')))],
            'reported_volume_m3' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return [
            'facility_id' => 'instalación',
            'code' => 'código',
            'name' => 'nombre',
            'parameters' => 'parámetros',
            'reported_volume_m3' => 'volumen',
        ];
    }
}
