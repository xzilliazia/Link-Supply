<?php

namespace App\Http\Requests;

class UpdateProductRequest extends ProductRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'image' => ['sometimes', 'required', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
        ];
    }
}
