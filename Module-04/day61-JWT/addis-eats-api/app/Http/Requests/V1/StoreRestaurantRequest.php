<?php

namespace App\Http\Requests\V1;

use App\Rules\TeleBirrNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRestaurantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');

        if (is_string($phone)) {
            $phone = preg_replace('/\s+/', '', $phone);

            if (str_starts_with($phone, '+251')) {
                $phone = '0' . substr($phone, 4);
            }
        }

        $this->merge([
            'phone' => $phone,
            'area' => is_string($this->input('area'))
                ? trim($this->input('area'))
                : $this->input('area'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'alpha_dash', 'unique:restaurants,slug'],
            'area' => [
                'required',
                Rule::in(config('addiseats.zones', [
                    'Bole',
                    'Kazanchis',
                    'Piassa',
                    'Megenagna',
                ])),
            ],
            'phone' => ['nullable', 'string', new TeleBirrNumber()],
        ];
    }

    public function bodyParameters(): array
    {
        return [
            'name' => [
                'description' => 'Name of the restaurant.',
                'example' => 'Addis Kitchen',
            ],
            'slug' => [
                'description' => 'Unique URL-friendly identifier for the restaurant.',
                'example' => 'addis-kitchen',
            ],
            'area' => [
                'description' => 'Restaurant delivery area. Must be one of the configured delivery zones.',
                'example' => 'Bole',
            ],
            'phone' => [
                'description' => 'Optional restaurant contact phone number.',
                'example' => '0912345678',
            ],
        ];
    }
}
