<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreDishImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'image' => [
                'required',
                'file',
                'image',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:5120',
                'dimensions:min_width=400,min_height=400,max_width=4000,max_height=4000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'image.required' => 'Please choose an image to upload.',
            'image.file' => 'The uploaded image could not be read. Please try again.',
            'image.image' => 'The file must be a valid JPEG, PNG or WebP image.',
            'image.mimetypes' => 'Only JPEG, PNG and WebP image files are accepted.',
            'image.max' => 'The image must be 5 MB or smaller.',
            'image.dimensions' => 'The image must be between 400×400 and 4000×4000 pixels.',
        ];
    }
}
