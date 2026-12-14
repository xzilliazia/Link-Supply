<?php

namespace App\Http\Requests;

class StoreProductRequest extends ProductRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'image' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
        ];
    }
}
