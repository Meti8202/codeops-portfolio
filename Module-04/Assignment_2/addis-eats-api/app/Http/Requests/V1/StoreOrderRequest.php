<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'restaurant_id' => [
                'required',
                'integer',
                'exists:restaurants,id',
            ],

            'delivery_area' => [
                'required',
                'string',
                'max:120',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
                'max:30',
            ],

            'items.*.dish_id' => [
                'required',
                'integer',
                'distinct',
                'exists:dishes,id',
            ],

            'items.*.quantity' => [
                'required',
                'integer',
                'between:1,50',
            ],
        ];
    }
}
