<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EnvironmentalLoginRequest extends FormRequest
{
    public function rules(): array
    {
        if ($this->routeIs('login.company.store')) {
            return ['company' => 'required|integer|min:1'];
        }

        return [
            'email' => 'required|email|max:255',
            'password' => 'required|string|max:255',
        ];
    }
}
