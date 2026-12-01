<?php

namespace App\Http\Requests;

use App\Support\DecimalInput;
use Illuminate\Foundation\Http\FormRequest;

class WaterRequest extends FormRequest
{
    /** Acepta cantidades como 4.866 o 4.866,5 en lecturas y metas; un texto no numérico falla en la regla "numeric". */
    protected function prepareForValidation(): void
    {
        if (in_array($this->route('operation'), ['reading', 'target'], true) && $this->has('value')) {
            $this->merge(['value' => DecimalInput::parse($this->input('value')) ?? $this->input('value')]);
        }
    }

    public function messages(): array
    {
        return [
            'value.required' => 'Captura el valor de la lectura.',
            'value.numeric' => 'El valor debe ser un número, por ejemplo 4.866 o 4.885,5.',
            'value.decimal' => 'El valor admite hasta 6 decimales.',
            'value.min' => 'El valor no puede ser negativo.',
            'meter.required' => 'Elige un medidor.',
            'at.required' => 'Indica la fecha y hora de la lectura.',
            'unit.required' => 'Elige la unidad de la lectura.',
        ];
    }

    public function rules(): array
    {
        $value = 'required|numeric|decimal:0,6|min:0|max:9999999999';
        $facility = 'required|integer|min:1';
        $date = 'date_format:Y-m-d';

        return match ($this->route('operation')) {
            'facility' => ['id' => 'nullable|integer', 'name' => 'required|string|max:200', 'type' => 'required|string|max:80', 'location' => 'nullable|string|max:255', 'responsible' => 'nullable|integer'],
            'area' => ['facility' => $facility, 'name' => 'required|string|max:150'],
            'meter' => ['id' => 'nullable|integer', 'facility' => $facility, 'area' => 'nullable|integer',
                'code' => 'required|string|max:80', 'name' => 'required|string|max:150', 'unit' => 'required|in:m3,L',
                'type' => 'required|in:cumulative,interval', 'method' => 'required|in:manual,automatic', 'active' => 'required|boolean'],
            'reading' => ['meter' => 'required|integer', 'at' => 'required|date_format:Y-m-d\TH:i', 'value' => $value,
                'unit' => 'required|in:m3,L', 'baseline' => 'nullable|in:reset,replacement', 'notes' => 'nullable|string|max:1000',
                'evidence' => 'nullable|file|mimes:jpg,jpeg,png|max:10240'],
            'organization' => ['name' => 'required|string|max:200', 'timezone' => 'required|timezone'],
            'target' => ['facility' => $facility, 'month' => 'required|date_format:Y-m', 'value' => $value.'|gt:0'],
            'rate' => ['facility' => $facility, 'from' => 'required|'.$date, 'until' => 'nullable|after:from|'.$date,
                'currency' => 'required|regex:/^[A-Z]{3}$/', 'value' => 'required|numeric|decimal:0,4|min:0|max:9999999999'],
            'membership' => ['user' => 'nullable|integer', 'email' => 'required_without:user|nullable|email|max:255',
                'role' => 'required|in:admin,manager,environmental_lead,operator,maintenance,auditor',
                'scope' => 'required|in:all,assigned', 'active' => 'required|boolean', 'facilities' => 'nullable|array', 'facilities.*' => 'integer|distinct'],
            'alert' => ['id' => 'required|integer', 'status' => 'required|in:open,reviewed,closed', 'responsible' => 'nullable|integer'],
            'incident' => ['facility' => $facility, 'alert' => 'nullable|integer', 'title' => 'required|string|max:200',
                'priority' => 'required|in:info,preventive,high,critical', 'responsible' => 'nullable|integer',
                'description' => 'nullable|string|max:2000', 'due' => 'nullable|'.$date],
            'event' => ['incident' => 'required|integer', 'status' => 'required|in:pending,investigating,in_progress,resolved,closed',
                'description' => 'required|string|max:2000', 'evidence' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240'],
            'report' => ['format' => 'required|in:csv,xlsx,pdf'],
        };
    }
}
