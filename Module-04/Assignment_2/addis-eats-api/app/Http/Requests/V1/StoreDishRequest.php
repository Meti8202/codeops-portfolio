<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Restaurant;

class StoreDishRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $routeRestaurant = $this->route('restaurant');
        if ($routeRestaurant instanceof Restaurant) {
            $this->merge(['restaurant_id' => $routeRestaurant->id, 'restaurant' => $routeRestaurant->name]);
        } elseif (! $this->filled('restaurant_id') && is_string($this->input('restaurant'))) {
            $restaurantId = Restaurant::query()->where('name', trim($this->input('restaurant')))->value('id');
            if ($restaurantId) $this->merge(['restaurant_id' => $restaurantId]);
        }
        $this->merge([
            'name' => is_string($this->input('name'))
                ? trim($this->input('name'))
                : $this->input('name'),

            'restaurant' => is_string($this->input('restaurant'))
                ? trim($this->input('restaurant'))
                : $this->input('restaurant'),

            'area' => is_string($this->input('area'))
                ? trim($this->input('area'))
                : $this->input('area'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'restaurant' => ['required', 'string', 'max:120'],
            'restaurant_id' => ['required', 'integer', 'exists:restaurants,id'],
            'price' => ['required', 'integer', 'min:1', 'max:1000000'],
            'is_fasting' => ['required', 'boolean'],
            'area' => [
                'required',
                Rule::in(config('addiseats.zones', [
                    'Bole',
                    'Kazanchis',
                    'Piassa',
                    'Megenagna',
                ])),
            ],
        ];
    }

    public function bodyParameters(): array
    {
        return [
            'name' => [
                'description' => 'Name of the dish.',
                'example' => 'Doro Wot',
            ],
            'restaurant' => [
                'description' => 'Name of the restaurant offering the dish.',
                'example' => 'Addis Kitchen',
            ],
            'price' => [
                'description' => 'Dish price in the smallest currency unit used by the API.',
                'example' => 250,
            ],
            'is_fasting' => [
                'description' => 'Whether the dish is suitable for fasting.',
                'example' => false,
            ],
            'area' => [
                'description' => 'Delivery area. Must be one of the configured delivery zones.',
                'example' => 'Bole',
            ],
        ];
    }
}
