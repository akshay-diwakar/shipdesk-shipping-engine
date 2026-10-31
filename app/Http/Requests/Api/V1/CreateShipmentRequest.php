<?php

namespace App\Http\Requests\Api\V1;

use App\Services\Couriers\CourierManager;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules for booking a shipment.
     * Design decision: Validate courier against registered adapter identifiers.
     */
    public function rules(CourierManager $courierManager): array
    {
        return [
            'courier' => ['required', 'string', Rule::in($courierManager->getSupportedIdentifiers())],
            'pickup_pincode' => ['required', 'string'],
            'delivery_pincode' => ['required', 'string'],
            'weight' => ['required_without:weight_grams', 'numeric', 'min:1'],
            'weight_grams' => ['required_without:weight', 'numeric', 'min:1'],
            'payment_mode' => ['required', 'string', 'in:cod,prepaid'],
            'amount' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * Standardize weight input in grams.
     */
    public function getWeightGrams(): int
    {
        return (int) ($this->input('weight_grams') ?? $this->input('weight'));
    }
}
