<?php

namespace App\Http\Requests;

use App\Models\Meter;
use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMeterReadingRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Pendiente: permisos por rol (operador, auditor) cuando existan usuarios y roles.
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = ['baseline' => $this->boolean('baseline')];

        $value = $this->input('value');
        if (is_string($value)) {
            // Si no se entiende, se conserva el texto para que falle la regla numérica.
            $merge['value'] = Format::parseNumber($value) ?? trim($value);
        }

        // La persona captura en la zona de presentación; la BD guarda UTC.
        $readAt = $this->input('read_at');
        if (is_string($readAt) && $readAt !== '') {
            $merge['read_at'] = Format::toUtc($readAt)?->format('Y-m-d H:i:s') ?? $readAt;
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'meter' => ['required', 'string', function (string $attribute, mixed $code, \Closure $fail) {
                // Dentro del alcance de la organización y activo.
                if (! Meter::query()->visible()->active()->where('code', $code)->exists()) {
                    $fail('El medidor seleccionado no existe o está inactivo.');
                }
            }],
            'read_at' => ['required', 'date', 'before_or_equal:now'],
            'value' => ['required', 'numeric', 'min:0', 'max:99999999999', 'decimal:0,3'],
            'baseline' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000', Rule::requiredIf(fn () => $this->boolean('baseline'))],
            'evidence' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'meter.required' => 'Selecciona el medidor.',
            'read_at.required' => 'Indica la fecha y hora de la lectura.',
            'read_at.date' => 'La fecha y hora no son válidas.',
            'read_at.before_or_equal' => 'La fecha y hora no pueden ser futuras.',
            'value.required' => 'Ingresa la lectura actual del medidor.',
            'value.numeric' => 'Escribe un número válido, por ejemplo 4.885 o 4.885,5.',
            'value.min' => 'La lectura no puede ser negativa.',
            'value.max' => 'La lectura es demasiado grande.',
            'value.decimal' => 'Usa como máximo 3 decimales.',
            'notes.required' => 'Explica el motivo de la nueva línea base (reinicio o sustitución).',
            'notes.max' => 'Las observaciones admiten hasta 1000 caracteres.',
            'evidence.image' => 'La evidencia debe ser una imagen.',
            'evidence.mimes' => 'La evidencia debe ser JPG, PNG o WebP.',
            'evidence.max' => 'La imagen no puede pesar más de 5 MB.',
            'evidence.uploaded' => 'No se pudo subir la imagen (máximo 5 MB).',
        ];
    }
}
