<?php
// backend/app/Http/Requests/LoginRequest.php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'business_slug' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:180'],
            'password' => ['required', 'string', 'min:6'],
            'account_type' => ['required', 'in:employee,customer'],
        ];
    }

    public function messages(): array
    {
        return [
            'business_slug.required' => 'Debes seleccionar el establecimiento al que deseas acceder.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Introduce un formato de correo electrónico válido.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'account_type.in' => 'El tipo de acceso debe ser personal del local o cliente.',
        ];
    }
}
