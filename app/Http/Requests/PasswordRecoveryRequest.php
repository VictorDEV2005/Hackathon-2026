<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class PasswordRecoveryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => 'required|email|max:255',
            ...($this->routeIs('password.update') ? [
                'token' => 'required|string',
                'password' => ['required', 'confirmed', Password::min(10)],
            ] : []),
        ];
    }
}
