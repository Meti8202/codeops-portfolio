<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexDishRequest extends FormRequest
{
     public function authorize(): bool
     {
          return true;
     }

     public function rules(): array
     {
          return [
               'area' => [
                    'sometimes',
                    'nullable',
                    'string',
                    Rule::in(config('addiseats.zones', [])),
               ],
               'max_price' => [
                    'sometimes',
                    'nullable',
                    'integer',
                    'min:1',
                    'max:1000000',
               ],
               'fasting' => [
                    'sometimes',
                    'boolean',
               ],
               'sort' => [
                    'sometimes',
                    'string',
                    Rule::in([
                         'name',
                         '-name',
                         'price',
                         '-price',
                         'created_at',
                         '-created_at',
                    ]),
               ],
               'per_page' => [
                    'sometimes',
                    'integer',
                    'min:1',
                    'max:100',
               ],
               'q' => [
                    'sometimes',
                    'nullable',
                    'string',
                    'max:120',
               ],
          ];
     }

     public function filters(): array
     {
          return $this->safe()->only([
               'area',
               'max_price',
               'fasting',
          ]);
     }
}
