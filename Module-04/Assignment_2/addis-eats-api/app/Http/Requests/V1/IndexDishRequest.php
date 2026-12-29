<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class IndexDishRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'area' => ['sometimes', 'string'],
            'max_price' => ['sometimes', 'integer', 'min:1'],
            'fasting' => ['sometimes', 'boolean'],
            'q' => ['sometimes', 'string', 'max:120'],
            'sort' => ['sometimes', 'string', 'max:32'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function filters(): array
    {
        return $this->only(['area', 'max_price', 'fasting', 'q']);
    }
}
