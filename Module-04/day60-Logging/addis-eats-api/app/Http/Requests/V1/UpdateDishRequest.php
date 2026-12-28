<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDishRequest extends FormRequest
{
     public function authorize(): bool
     {
          return true;
     }

     protected function prepareForValidation(): void
     {
          $data = [];

          foreach (['name', 'restaurant', 'area'] as $field) {
               if (is_string($this->input($field))) {
                    $data[$field] = trim($this->input($field));
               }
          }

          if ($data !== []) {
               $this->merge($data);
          }
     }

     public function rules(): array
     {
          return [
               'name' => ['sometimes', 'required', 'string', 'max:120'],
               'restaurant' => ['sometimes', 'required', 'string', 'max:120'],
               'price' => ['sometimes', 'required', 'integer', 'min:1', 'max:1000000'],
               'is_fasting' => ['sometimes', 'required', 'boolean'],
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
          ];
     }

     public function bodyParameters(): array
     {
          return [
               'name' => [
                    'description' => 'Updated dish name.',
                    'example' => 'Special Doro Wot',
               ],
               'restaurant' => [
                    'description' => 'Updated restaurant name.',
                    'example' => 'Addis Kitchen',
               ],
               'price' => [
                    'description' => 'Updated dish price in the smallest currency unit used by the API.',
                    'example' => 300,
               ],
               'is_fasting' => [
                    'description' => 'Whether the dish is suitable for fasting.',
                    'example' => true,
               ],
               'area' => [
                    'description' => 'Updated delivery area. Must be one of the configured delivery zones.',
                    'example' => 'Bole',
               ],
          ];
     }
}
