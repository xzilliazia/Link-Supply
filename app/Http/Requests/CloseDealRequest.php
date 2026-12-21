<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CloseDealRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $allowedPaymentMethods = [...array_keys(config('supplylink.payment_methods', [])), 'instant_pay'];

        return [
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'string', 'max:30'],
            'shipping_street' => ['required', 'string', 'max:500'],
            'shipping_city' => ['required', 'string', 'max:255'],
            'shipping_province' => ['required', 'string', 'max:255'],
            'shipping_postal_code' => ['nullable', 'string', 'max:10'],
            'payment_method' => ['required', 'string', Rule::in($allowedPaymentMethods)],
            'logistics_partner_id' => ['nullable', 'integer', 'exists:logistics_partners,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
