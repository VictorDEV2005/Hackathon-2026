<?php

namespace App\Http\Requests;

use App\Models\Facility;
use App\Models\FacilityArea;
use App\Models\Meter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Alta (POST) y edición (PUT) de medidores. */
class MeterRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Pendiente: solo administración, cuando existan roles.
        return true;
    }

    private function meter(): ?Meter
    {
        $meter = $this->route('meter');

        return $meter instanceof Meter ? $meter : null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
    }

    public function rules(): array
    {
        $meter = $this->meter();
        $facilityId = $meter?->facility_id ?? $this->input('facility_id');

        return [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9-]+$/', Rule::unique('meters', 'code')->ignore($meter?->id)],
            'name' => ['required', 'string', 'max:80'],
            'facility_id' => $meter ? [] : ['required', function (string $attribute, mixed $id, \Closure $fail) {
                if (! Facility::query()->visible()->whereKey($id)->exists()) {
                    $fail('Selecciona una instalación válida.');
                }
            }],
            'facility_area_id' => ['nullable', function (string $attribute, mixed $id, \Closure $fail) use ($facilityId) {
                if (! FacilityArea::query()->where('facility_id', $facilityId)->whereKey($id)->exists()) {
                    $fail('El área no pertenece a la instalación.');
                }
            }],
            'new_area' => ['nullable', 'string', 'max:60'],
            'status' => ['required', Rule::in([Meter::STATUS_ACTIVE, Meter::STATUS_INACTIVE])],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Ingresa el identificador del medidor.',
            'code.max' => 'El identificador admite hasta 20 caracteres.',
            'code.regex' => 'Usa solo letras, números y guiones (por ejemplo MED-001).',
            'code.unique' => 'Ya existe un medidor con ese identificador.',
            'name.required' => 'Ingresa el nombre del medidor.',
            'name.max' => 'El nombre admite hasta 80 caracteres.',
            'facility_id.required' => 'Selecciona la instalación.',
            'new_area.max' => 'El nombre del área admite hasta 60 caracteres.',
            'status.required' => 'Selecciona el estado.',
            'status.in' => 'El estado no es válido.',
        ];
    }
}
