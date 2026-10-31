<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class GetRatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for rate calculation.
     * Design decision: Accepts either 'weight' or 'weight_grams' for client convenience.
     */
    public function rules(): array
    {
        return [
            'pickup_pincode' => ['required', 'string'],
            'delivery_pincode' => ['required', 'string'],
            'weight' => ['required_without:weight_grams', 'numeric', 'min:1'],
            'weight_grams' => ['required_without:weight', 'numeric', 'min:1'],
            'payment_mode' => ['required', 'string', 'in:cod,prepaid'],
        ];
    }

    /**
     * Get standardized weight in grams.
     */
    public function getWeightGrams(): int
    {
        return (int) ($this->input('weight_grams') ?? $this->input('weight'));
    }
}
