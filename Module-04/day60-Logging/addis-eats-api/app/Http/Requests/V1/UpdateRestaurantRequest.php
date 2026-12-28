<?php

namespace App\Http\Requests\V1;

use App\Rules\TeleBirrNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRestaurantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if (is_string($this->input('phone'))) {
            $phone = preg_replace('/\s+/', '', $this->input('phone'));

            if (str_starts_with($phone, '+251')) {
                $phone = '0' . substr($phone, 4);
            }

            $data['phone'] = $phone;
        }

        if (is_string($this->input('area'))) {
            $data['area'] = trim($this->input('area'));
        }

        if ($data !== []) {
            $this->merge($data);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'slug' => [
                'sometimes',
                'required',
                'string',
                'alpha_dash',
                Rule::unique('restaurants', 'slug')
                    ->ignore($this->route('restaurant')),
            ],
            'area' => [
                'sometimes',
                'required',
                Rule::in(config('addiseats.zones', [
                    'Bole',
                    'Kazanchis',
                    'Piassa',
                    'Megenagna',
                ])),
            ],
            'phone' => [
                'sometimes',
                'nullable',
                'string',
                new TeleBirrNumber(),
            ],
        ];
    }

    public function bodyParameters(): array
    {
        return [
            'name' => [
                'description' => 'Updated restaurant name.',
                'example' => 'Addis Kitchen',
            ],
            'slug' => [
                'description' => 'Updated unique URL-friendly restaurant identifier.',
                'example' => 'addis-kitchen',
            ],
            'area' => [
                'description' => 'Updated restaurant delivery area. Must be one of the configured delivery zones.',
                'example' => 'Kazanchis',
            ],
            'phone' => [
                'description' => 'Updated restaurant contact phone number. Can be null.',
                'example' => '0912345678',
            ],
        ];
    }
}
