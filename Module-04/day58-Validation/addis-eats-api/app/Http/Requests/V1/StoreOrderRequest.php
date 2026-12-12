
<?php

namespace App\Http\Requests\V1;

use App\Models\Dish;
use App\Rules\TeleBirrNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
{
     public function authorize(): bool
     {
          return true;
     }

     protected function prepareForValidation(): void
     {
          $phone = preg_replace('/\s+/', '', (string) $this->input('phone'));

          if (str_starts_with($phone, '+251')) {
               $phone = '0' . substr($phone, 4);
          }

          $this->merge([
               'phone' => $phone,
          ]);
     }

     public function rules(): array
     {
          return [
               'area' => [
                    'required',
                    Rule::in(config('addiseats.zones', [
                         'Bole',
                         'Kazanchis',
                         'Piassa',
                         'Megenagna',
                    ])),
               ],
               'phone' => ['required', 'string', new TeleBirrNumber()],
               'items' => ['required', 'array', 'min:1', 'max:30'],
               'items.*.dish_id' => ['required', 'integer', 'exists:dishes,id'],
               'items.*.quantity' => ['required', 'integer', 'between:1,50'],
          ];
     }

     public function after(): array
     {
          return [
               function (Validator $validator): void {
                    if ($validator->errors()->isNotEmpty()) {
                         return;
                    }

                    $dishIds = collect($this->input('items'))
                         ->pluck('dish_id')
                         ->unique();

                    $areas = Dish::query()
                         ->whereIn('id', $dishIds)
                         ->distinct()
                         ->pluck('area');

                    if ($areas->count() > 1) {
                         $validator->errors()->add(
                              'items',
                              'All dishes in one order must belong to the same area.'
                         );
                    }
               },
          ];
     }
}
