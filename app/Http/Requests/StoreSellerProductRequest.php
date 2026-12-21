<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSellerProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isSeller();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:200'],
            'price' => ['required', 'integer', 'min:100'],
            'price_unit' => ['required', 'string', 'max:20'],
            'min_order' => ['required', 'integer', 'min:1'],
            'min_order_unit' => ['required', 'string', 'max:20'],
            'stock' => ['required', 'integer', 'min:0'],
            'stock_unit' => ['required', 'string', 'max:20'],
            'location' => ['required', 'string', 'max:150'],
            'province' => ['required', 'string', 'max:100'],
            'accepts_bulk' => ['nullable', 'boolean'],
            'bulk_min_qty' => ['nullable', 'integer', 'min:1'],
            'description' => ['required', 'string', 'max:2000'],
        ];
    }
}
