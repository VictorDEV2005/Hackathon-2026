<?php

namespace App\Http\Requests;

use App\Services\EnvironmentalWorkspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnvironmentalRequest extends FormRequest
{
    public function rules(): array
    {
        $number = ['numeric', 'decimal:0,6', 'between:-999999999999.999999,999999999999.999999'];
        $parameter = Rule::in(array_keys(EnvironmentalWorkspace::UNITS));
        $date = 'date_format:Y-m-d|after_or_equal:0001-01-01';
        $pdf = 'file|mimes:pdf|max:10240';

        return match ($this->route('operation')) {
            'point' => [
                'id' => 'nullable|integer', 'installation' => 'required_without:id|nullable|integer',
                'name' => 'required|string|max:150', 'destination' => 'required|string|max:200',
                'volume' => ['required', 'min:0', ...$number],
                'parameters' => 'required|array|min:1', 'parameters.*' => ['required', 'distinct', $parameter],
            ],
            'sampling', 'measurement', 'criterion', 'study' => [
                'point' => 'required|integer',
                ...match ($this->route('operation')) {
                    'sampling' => ['date' => 'required|'.$date],
                    'measurement' => [
                        'date' => 'required|'.$date, 'parameter' => ['required', $parameter],
                        'value' => ['required', ...$number], 'unit' => ['required', Rule::in(EnvironmentalWorkspace::UNITS)],
                        'method' => 'required|string|max:150', 'source' => 'required|string|max:150',
                        'volume' => ['nullable', 'min:0', ...$number],
                        'evidence' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240', 'notes' => 'nullable|string|max:500',
                    ],
                    'criterion' => [
                        'parameter' => ['required', $parameter], 'from' => 'required|'.$date,
                        'until' => 'nullable|after_or_equal:from|'.$date, 'reference' => 'required|string|max:200',
                        'version' => 'required|string|max:60', 'exempt' => 'sometimes|in:1',
                        'min' => ['nullable', ...$number], 'max' => ['nullable', ...$number],
                        'band' => ['required', 'min:0', ...$number],
                    ],
                    'study' => ['date' => 'required|'.$date, 'laboratory' => 'required|integer', 'analysis' => 'required|string|max:150'],
                },
            ],
            'laboratory' => [
                'name' => 'required|string|max:180', 'accreditation' => 'required|string|max:150',
                'until' => 'required|'.$date, 'scope' => 'required|string|max:200', 'certificate' => 'nullable|'.$pdf,
            ],
            'report' => ['study' => 'required|integer', 'report' => 'required|'.$pdf],
        };
    }

    public function messages(): array
    {
        return [
            'required' => 'Completa el campo :attribute.',
            'date_format' => 'La fecha de :attribute debe tener formato AAAA-MM-DD.',
            'after_or_equal' => 'El fin de vigencia debe ser igual o posterior al inicio.',
            'mimes' => 'El archivo no tiene un formato admitido.',
            'max.file' => 'El archivo supera los 10 MB.',
        ];
    }
}
