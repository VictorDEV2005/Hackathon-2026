<?php

namespace App\Http\Requests;

use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;

class StoreMeterReadingRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Pendiente: aplicar políticas por organización cuando exista autenticación.
        return true;
    }

    protected function prepareForValidation(): void
    {
        $value = $this->input('value');

        if (is_string($value)) {
            // Si no se entiende, se conserva el texto para que falle la regla numérica.
            $this->merge(['value' => Format::parseNumber($value) ?? trim($value)]);
        }
    }

    public function rules(): array
    {
        return [
            'meter' => ['required', 'string', 'exists:meters,code'],
            'read_at' => ['required', 'date', 'before_or_equal:now'],
            'value' => ['required', 'numeric', 'min:0', 'max:99999999999', 'decimal:0,3'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'evidence' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'meter.required' => 'Selecciona el medidor.',
            'meter.exists' => 'El medidor seleccionado no existe.',
            'read_at.required' => 'Indica la fecha y hora de la lectura.',
            'read_at.date' => 'La fecha y hora no son válidas.',
            'read_at.before_or_equal' => 'La fecha y hora no pueden ser futuras.',
            'value.required' => 'Ingresa la lectura actual del medidor.',
            'value.numeric' => 'Escribe un número válido, por ejemplo 4.885 o 4.885,5.',
            'value.min' => 'La lectura no puede ser negativa.',
            'value.max' => 'La lectura es demasiado grande.',
            'value.decimal' => 'Usa como máximo 3 decimales.',
            'notes.max' => 'Las observaciones admiten hasta 1000 caracteres.',
            'evidence.image' => 'La evidencia debe ser una imagen.',
            'evidence.mimes' => 'La evidencia debe ser JPG, PNG o WebP.',
            'evidence.max' => 'La imagen no puede pesar más de 5 MB.',
            'evidence.uploaded' => 'No se pudo subir la imagen (máximo 5 MB).',
        ];
    }
}
