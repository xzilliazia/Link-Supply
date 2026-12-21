<?php

namespace App\Http\Requests;

use App\Models\InstantPaySchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInstantPayScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $allowedPaymentMethods = array_keys(config('supplylink.payment_methods', []));

        return [
            'seller_id' => ['required', 'integer', 'exists:users,id'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'item_name' => ['required', 'string', 'max:180'],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_price' => ['required', 'integer', 'min:100'],
            'frequency' => ['required', Rule::in([
                InstantPaySchedule::FREQUENCY_DAILY,
                InstantPaySchedule::FREQUENCY_WEEKLY,
                InstantPaySchedule::FREQUENCY_CUSTOM,
            ])],
            'schedule_date' => ['nullable', 'required_if:frequency,custom', 'date'],
            'schedule_day_of_week' => ['nullable', 'required_if:frequency,weekly', 'integer', 'min:0', 'max:6'],
            'schedule_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'payment_method' => ['required', 'string', Rule::in($allowedPaymentMethods)],
            'logistics_partner_id' => ['nullable', 'integer', 'exists:logistics_partners,id'],
        ];
    }
}
