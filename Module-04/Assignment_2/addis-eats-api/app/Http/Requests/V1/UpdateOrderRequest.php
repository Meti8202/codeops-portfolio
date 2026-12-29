<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // OrderPolicy is applied by authorizeResource().
    }

    public function rules(): array
    {
        return [
            'area' => [
                'sometimes',
                'required',
                'string',
                Rule::in(config('addiseats.zones', [])),
            ],
        ];
    }
}
