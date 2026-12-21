<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDemandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'commodity' => ['required', 'string', 'max:150'],
            'location' => ['required', 'string', 'max:150'],
            'surrounding_areas' => ['nullable', 'array', 'max:10'],
            'surrounding_areas.*' => ['string', 'max:100'],
            'surrounding_areas_text' => ['nullable', 'string', 'max:300'],
            'province' => ['nullable', 'string', 'max:100'],
            'target_price' => ['required', 'integer', 'min:100'],
            'price_unit' => ['nullable', 'string', 'max:20'],
            'quantity' => ['required', 'integer', 'min:1'],
            'is_bulk' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return list<string> */
    public function normalizedSurroundingAreas(): array
    {
        $areas = $this->validated('surrounding_areas');
        if (is_array($areas)) {
            return array_values(array_filter(array_map('trim', $areas)));
        }

        $text = (string) ($this->validated('surrounding_areas_text') ?? '');
        if (trim($text) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $text))));
    }
}
