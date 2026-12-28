<?php

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'telebirr_number' => [
                'required',
                'string',
                'regex:/^09\d{8}$/',
                'unique:users,telebirr_number',
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
